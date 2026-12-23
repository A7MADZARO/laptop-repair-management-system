<?php

use App\Http\Middleware\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;

final class RouteAccessTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    public static function roles(): array
    {
        return [
            'customer' => ['customer', ['devices', 'services']],
            'technician' => ['technician', ['parts', 'services']],
            'staff' => ['staff', ['devices', 'services', 'parts', 'customers', 'technicians', 'settings']],
            'manager' => ['manager', ['devices', 'services', 'parts', 'customers', 'technicians', 'settings', 'employees', 'users']],
        ];
    }

    #[DataProvider('roles')]
    public function testRoleAccessAtTheApiBoundary(string $role, array $visible): void
    {
        $user = User::create([
            'name' => 'Test', 'email' => $role.'@example.test', 'phone' => '0590000000',
            'password_hash' => Hash::make('test-password'), 'role' => $role,
            'is_active' => true, 'email_verified_at' => now(),
        ]);
        $this->withToken($user->createToken('roles')->plainTextToken);

        foreach (['devices', 'services', 'parts', 'customers', 'technicians', 'settings', 'employees', 'users'] as $resource) {
            $this->getJson('/api/v1/'.$resource)->assertStatus(in_array($resource, $visible, true) ? 200 : 403);
        }

        // Deny the wrong role before validation, resource lookup or any write.
        if ($role !== 'manager') {
            $this->postJson('/api/v1/employees/99/invite')->assertForbidden();
            $this->putJson('/api/v1/users/99')->assertForbidden();
            $this->postJson('/api/v1/services')->assertForbidden();
            $this->getJson('/api/v1/reports/revenue/pdf')->assertForbidden();
        }
        if ($role !== 'technician') {
            $this->patchJson('/api/v1/orders/99/claim')->assertForbidden();
            $this->postJson('/api/v1/orders/99/parts')->assertForbidden();
        } else {
            $this->getJson('/api/v1/invoices/99/pdf')->assertForbidden();
        }
        if (!in_array($role, ['staff', 'manager'], true)) {
            $this->patchJson('/api/v1/orders/99/assign')->assertForbidden();
            $this->postJson('/api/v1/orders/99/invoice')->assertForbidden();
            $this->patchJson('/api/v1/invoices/99/pay')->assertForbidden();
        }
    }

    private function signInAs(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('service-access')->plainTextToken);
    }

    private function orderWithService(): array
    {
        $owner = User::create(['name' => 'Owner', 'role' => 'customer', 'is_active' => true]);
        $tech = User::create(['name' => 'Assigned', 'role' => 'technician', 'is_active' => true]);
        $device = DB::table('devices')->insertGetId([
            'customer_id' => $owner->id, 'serial_number' => 'US-19', 'brand' => 'Dell', 'model' => 'Latitude',
        ]);
        $id = DB::table('repair_orders')->insertGetId([
            'order_number' => 'US-19', 'device_id' => $device, 'created_by' => $owner->id,
            'technician_id' => $tech->id, 'status' => 'Under Repair', 'source' => 'online',
            'fault_description' => 'Power jack',
        ]);
        $this->signInAs($tech);
        $path = "/api/v1/orders/$id";
        $item = $this->postJson("$path/services", ['custom_name' => 'Labour', 'price' => '60.00'])
            ->assertCreated()->json('data.id');

        return [$path, $item, $owner, $tech];
    }

    public static function billingRoles(): array
    {
        return ['staff' => ['staff'], 'manager' => ['manager']];
    }

    #[DataProvider('billingRoles')]
    public function testReadyServicePriceCanOnlyBeAdjustedBeforeInvoicing(string $role): void
    {
        [$path, $item] = $this->orderWithService();
        $line = "$path/services/$item";
        $this->patchJson("$path/status", ['status' => 'Ready'])->assertOk();
        $this->putJson($line, ['price' => '55.00'])->assertConflict();

        $this->signInAs(User::create(['name' => $role, 'role' => $role, 'is_active' => true]));
        $this->postJson("$path/services", ['custom_name' => 'Extra', 'price' => '5.00'])->assertForbidden();
        $this->deleteJson($line)->assertForbidden();
        $agreed = ['price' => '50.75', 'price_note' => 'Agreed with customer'];
        $this->putJson($line, $agreed)->assertOk()
            ->assertJsonPath('data.price', $agreed['price'])
            ->assertJsonPath('data.price_note', $agreed['price_note']);

        $invoice = $this->postJson("$path/invoice")->assertCreated()
            ->assertJsonPath('data.items.0.unit_price', $agreed['price'])
            ->assertJsonPath('data.total_amount', $agreed['price'])->json('data.id');
        $this->putJson($line, ['price' => '1.00', 'price_note' => 'Late change'])->assertConflict();
        $this->assertDatabaseHas('order_services', ['id' => $item] + $agreed);
        $this->assertDatabaseHas('invoice_items', ['invoice_id' => $invoice, 'unit_price' => $agreed['price']]);
    }

    public function testOnlyAssignedTechnicianCanAddAndRemoveOrderServices(): void
    {
        [$path, $item, $owner, $tech] = $this->orderWithService();
        $line = "$path/services/$item";
        $other = User::create(['name' => 'Other', 'role' => 'technician', 'is_active' => true]);
        foreach ([$owner, $other] as $actor) {
            $this->signInAs($actor);
            $this->postJson("$path/services", ['custom_name' => 'Extra', 'price' => '5.00'])->assertForbidden();
            $this->putJson($line, ['price' => '1.00'])->assertForbidden();
            $this->deleteJson($line)->assertForbidden();
        }
        $this->assertDatabaseCount('order_services', 1);
        $this->assertDatabaseHas('order_services', ['id' => $item, 'price' => '60.00']);

        $this->signInAs($tech);
        $this->putJson($line, ['price' => '55.00'])->assertOk()->assertJsonPath('data.price', '55.00');
        $this->deleteJson($line)->assertNoContent();
        $this->assertDatabaseCount('order_services', 0);
    }

    public function testAuthenticationPrecedesRoleChecks(): void
    {
        $this->getJson('/api/v1/employees')->assertUnauthorized();
        $this->assertSame(Role::class, Route::getMiddleware()['role']);
        foreach (['employees', 'users', 'reports/revenue', 'reports/revenue/pdf'] as $path) {
            $route = Route::getRoutes()->match(Request::create('/api/v1/'.$path));
            $this->assertContains('role:manager', $route->gatherMiddleware(), $path);
        }
    }
}
