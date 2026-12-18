<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

final class PartLockTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    public function test_pickup_and_delivery_freeze_stock_and_line_items(): void
    {
        $tech = User::create(['name' => 'Tech', 'role' => 'technician',
            'email_verified_at' => now(), 'is_active' => true]);
        $owner = User::create(['name' => 'Owner', 'role' => 'customer', 'is_active' => true]);
        $this->withToken($tech->createToken('test')->plainTextToken);
        $device = DB::table('devices')->insertGetId(['customer_id' => $owner->id,
            'serial_number' => 'QA-85', 'brand' => 'Dell', 'model' => 'Latitude']);
        $order = DB::table('repair_orders')->insertGetId(['order_number' => 'QA-85',
            'device_id' => $device, 'created_by' => $owner->id, 'technician_id' => $tech->id,
            'status' => 'Under Repair', 'source' => 'online', 'fault_description' => 'Power']);
        $part = DB::table('spare_parts')->insertGetId(['name' => 'Cable',
            'unit_price' => '12.25', 'quantity' => 5]);
        $path = '/api/v1/orders/'.$order.'/parts';
        $payload = ['part_id' => $part, 'quantity' => 2];
        $id = $this->postJson($path, $payload)->assertCreated()->json('data.id');
        DB::table('spare_parts')->where('id', $part)->update(['unit_price' => '13.00']);
        foreach (['Ready', 'Delivered'] as $state) {
            DB::table('repair_orders')->where('id', $order)->update(['status' => $state]);
            $this->postJson($path, $payload)->assertConflict();
            $this->deleteJson($path.'/'.$id)->assertConflict();
            $this->assertDatabaseCount('order_parts', 1);
            $this->assertDatabaseHas('order_parts', ['id' => $id, 'unit_price' => '12.25'] + $payload);
            $this->assertDatabaseHas('spare_parts', ['id' => $part, 'quantity' => 3]);
        }
    }
}
