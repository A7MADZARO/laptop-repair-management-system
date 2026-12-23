<?php
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

final class ReviewServiceBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    public function testStaffThenManagerRepriceTheSameLineAndInvoiceCannotDrift(): void
    {
        $this->assertSame('repair_test', DB::connection()->getDatabaseName());
        foreach (['customer', 'technician', 'other', 'staff', 'manager'] as $key) {
            $users[$key] = User::create(['role' => $key === 'other' ? 'technician' : $key, 'name' => $key, 'is_active' => true]);
            $tokens[$key] = $users[$key]->createToken('review')->plainTextToken;
        }
        $as = function ($key) use ($tokens) {
            $this->app['auth']->forgetGuards();
            $this->withToken($tokens[$key]);
        };
        $owner = $users['customer']->id;
        $device = DB::table('devices')->insertGetId(['customer_id' => $owner, 'brand' => 'QA', 'model' => 'Fixture', 'serial_number' => 'XYZ']);
        $order = DB::table('repair_orders')->insertGetId(['order_number' => 'R-74', 'device_id' => $device, 'created_by' => $owner, 'technician_id' => $users['technician']->id, 'status' => 'Under Repair', 'source' => 'online', 'fault_description' => 'Fixture']);
        $path = "/api/v1/orders/$order";
        $list = "$path/services";
        $body = ['custom_name' => 'Test line', 'price' => '30.50'];
        $this->postJson($list, $body)->assertUnauthorized();
        $as('technician');
        $tmp = $this->postJson($list, $body)->assertCreated()->json('data.id');
        $this->deleteJson("$list/$tmp")->assertNoContent();
        $this->assertDatabaseMissing('order_services', ['id' => $tmp]);
        $line = $this->postJson($list, $body)->assertCreated()->json('data.id');
        $url = "$list/$line";
        foreach (['customer', 'other', 'staff', 'manager'] as $key) {
            $as($key);
            $this->postJson($list, $body)->assertForbidden();
            $this->deleteJson($url)->assertForbidden();
            if (in_array($key, ['customer', 'other'])) {
                $this->putJson($url, ['price' => '1.99'])->assertForbidden();
            }
        }
        $this->assertDatabaseCount('order_services', 1);
        $as('technician');
        $this->patchJson("$path/status", ['status' => 'Ready'])->assertOk();
        foreach (['staff' => '45.25', 'manager' => '51.75'] as $key => $value) {
            $as($key);
            $this->putJson($url, ['price' => $value, 'price_note' => $key])->assertOk();
            $this->assertDatabaseHas('order_services', ['id' => $line, 'price' => $value, 'price_note' => $key]);
            echo "$key Ready PUT 200 persisted $value\n";
        }
        $invoice = $this->postJson("$path/invoice")->assertCreated()->assertJsonPath('data.total_amount', '51.75')->json('data.id');
        foreach (['staff', 'manager'] as $key) {
            $as($key);
            $this->putJson($url, ['price' => '99.99'])->assertStatus(409);
            $this->getJson("/api/v1/invoices/$invoice")->assertOk()->assertJsonPath('data.total_amount', '51.75');
            echo "$key billed PUT 409 total intact\n";
        }
        $this->assertDatabaseHas('order_services', ['id' => $line, 'price' => '51.75', 'price_note' => 'manager']);
        $this->assertDatabaseHas('invoice_items', ['invoice_id' => $invoice, 'unit_price' => '51.75']);
    }
}
