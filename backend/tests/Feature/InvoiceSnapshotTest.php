<?php

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/OrderContractCase.php';

final class InvoiceSnapshotTest extends OrderContractCase
{
    public function test_invoice_uses_reserved_quantities_and_agreed_prices_to_the_cent(): void
    {
        $tech = $this->actor('technician');
        $order = $this->orderFor($this->actor('customer'), 'Under Repair', ['technician_id' => $tech->id]);
        $url = "/api/v1/orders/{$order->id}";
        $this->authenticate($tech);
        foreach ([['Clip', '0.10', 3], ['Cable', '12.25', 2]] as [$name, $price, $quantity]) {
            $id = DB::table('spare_parts')->insertGetId([
                'name' => $name, 'unit_price' => $price, 'quantity' => 10,
            ]);
            $this->postJson("$url/parts", ['part_id' => $id, 'quantity' => $quantity])->assertCreated();
            DB::table('spare_parts')->where('id', $id)->update(['unit_price' => '99.99']);
        }
        $service = DB::table('services')->insertGetId(['name' => 'Labour', 'approx_price' => '60.00']);
        $item = $this->postJson("$url/services", ['service_id' => $service, 'price' => '55.00'])
            ->assertCreated()->json('data.id');
        $order->update(['status' => 'Ready']);
        $edit = "$url/services/$item";
        $this->authenticate($this->actor('staff'));
        $this->putJson($edit, ['price' => '51.25'])->assertOk()->assertJsonPath('data.price', '51.25');
        $this->authenticate($this->actor('manager'));
        $this->putJson($edit, ['price' => '50.75'])->assertOk()->assertJsonPath('data.price', '50.75');
        DB::table('services')->where('id', $service)->update(['approx_price' => '80.00']);

        $invoice = $this->postJson("$url/invoice")->assertCreated()->assertJsonCount(3, 'data.items')
            ->assertJsonPath('data.total_amount', '75.55')->json('data.id');
        foreach ([['part', 'Clip', 3, '0.10'], ['part', 'Cable', 2, '12.25'], ['service', 'Labour', 1, '50.75']] as [$type, $description, $quantity, $price]) {
            $this->assertDatabaseHas('invoice_items', [
                'invoice_id' => $invoice, 'item_type' => $type, 'description' => $description,
                'quantity' => $quantity, 'unit_price' => $price,
            ]);
        }
        $this->putJson($edit, ['price' => '0.01'])->assertConflict();
        $this->assertDatabaseHas('order_services', ['id' => $item, 'price' => '50.75']);
        $this->getJson("/api/v1/invoices/$invoice")->assertOk()->assertJsonPath('data.total_amount', '75.55');
    }

    public function test_ready_order_is_billed_once_and_payment_is_required_before_delivery(): void
    {
        $this->freezeSecond();
        $staff = $this->actor('staff');
        $order = $this->orderFor($this->actor('customer'), 'Under Repair');
        $url = "/api/v1/orders/{$order->id}";
        $this->authenticate($staff);
        $part = DB::table('spare_parts')->insertGetId(['name' => 'RAM', 'quantity' => 2, 'unit_price' => '30.00']);
        DB::table('order_parts')->insert([
            'order_id' => $order->id, 'part_id' => $part, 'quantity' => 2, 'unit_price' => '30.00',
        ]);
        DB::table('order_services')->insert([
            'order_id' => $order->id, 'custom_name' => 'Labour', 'price' => '50.00',
            'added_by' => $this->actor('technician')->id,
        ]);
        $this->postJson("$url/invoice")->assertUnprocessable();
        $order->update(['status' => 'Ready']);
        $deliver = fn () => $this->patchJson("$url/status", ['status' => 'Delivered']);
        $deliver()->assertConflict();
        $invoice = $this->postJson("$url/invoice")->assertCreated()
            ->assertJsonPath('data.total_amount', '110.00')->assertJsonPath('data.status', 'unpaid')
            ->assertJsonCount(2, 'data.items')->json('data');
        $this->assertNotEmpty($invoice['invoice_number']);
        $this->postJson("$url/invoice")->assertConflict();
        $this->assertDatabaseCount('invoices', 1);
        $deliver()->assertConflict();
        $this->patchJson("/api/v1/invoices/{$invoice['id']}/pay")->assertOk();
        $this->assertDatabaseHas('invoices', [
            'order_id' => $order->id, 'status' => 'paid', 'paid_by' => $staff->id,
            'paid_at' => now()->toDateTimeString(),
        ]);
        $deliver()->assertOk()->assertJsonPath('data.status', 'Delivered');
    }
}
