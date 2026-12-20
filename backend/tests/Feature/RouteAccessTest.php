<?php

use App\Http\Middleware\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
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
