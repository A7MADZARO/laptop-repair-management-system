<?php

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/OrderContractCase.php';

final class IntakeBillingTest extends OrderContractCase
{
    public function test_hand_in_is_recorded_once_and_customer_cancellation_ends_at_receipt(): void
    {
        $this->freezeSecond();
        $customer = $this->actor('customer');
        $order = $this->orderFor($customer, 'Booked');
        $path = "/api/v1/orders/{$order->id}";
        $this->authenticate($customer);
        $this->postJson("$path/cancel", ['reason' => ' '])->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->authenticate($this->actor('staff'));
        $received = now()->toDateTimeString();
        $this->patchJson("$path/confirm")->assertOk()->assertJsonPath('data.status', 'Received');
        $this->travel(1)->minutes();
        $this->patchJson("$path/confirm")->assertUnprocessable();
        $this->authenticate($customer);
        $this->postJson("$path/cancel", ['reason' => 'Changed my mind'])->assertForbidden();
        $this->assertDatabaseHas('repair_orders', [
            'id' => $order->id, 'received_at' => $received, 'status' => 'Received', 'cancel_reason' => null,
        ]);
        $this->assertDatabaseCount('order_status_history', 1);
    }

    public function test_inspection_invoice_for_cancellation_requires_a_diagnosis_and_cannot_repeat(): void
    {
        DB::table('settings')->updateOrInsert(['key' => 'inspection_fee'], ['value' => '20.00']);
        $customer = $this->actor('customer');
        $staff = $this->actor('staff');
        $tech = $this->actor('technician');
        $this->authenticate($staff);
        foreach (['Booked', 'Received'] as $state) {
            $order = $this->orderFor($customer, $state);
            $path = "/api/v1/orders/{$order->id}";
            $this->postJson("$path/cancel", ['reason' => 'Returned'])->assertOk();
            $this->postJson("$path/invoice")->assertUnprocessable();
        }
        $this->assertDatabaseCount('invoices', 0);

        $order = $this->orderFor($customer, 'Received', ['technician_id' => $tech->id]);
        $path = "/api/v1/orders/{$order->id}";
        $this->authenticate($tech);
        $this->patchJson("$path/status", ['status' => 'Under Diagnosis'])->assertOk();
        $this->authenticate($staff);
        $this->postJson("$path/cancel", ['reason' => 'Declined quote'])->assertOk()
            ->assertJsonPath('data.cancel_reason', 'Declined quote');
        $this->postJson("$path/invoice")->assertCreated()->assertJsonPath('data.type', 'inspection')
            ->assertJsonPath('data.total_amount', '20.00')->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.item_type', 'inspection_fee');
        $this->postJson("$path/invoice")->assertConflict();
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('invoice_items', 1);
    }

    public function test_invalid_stock_and_non_manager_writes_preserve_the_original_values(): void
    {
        $this->authenticate($this->actor('manager'));
        $data = ['name' => 'Cable', 'quantity' => 2, 'unit_price' => '3.75'];
        $id = $this->postJson('/api/v1/parts', $data)->assertCreated()->json('data.id');
        $path = "/api/v1/parts/$id";
        foreach (['quantity', 'unit_price'] as $key) {
            $this->putJson($path, [$key => -1] + $data)->assertUnprocessable()->assertJsonValidationErrors($key);
            $this->assertDatabaseHas('spare_parts', ['id' => $id] + $data);
        }
        foreach (['technician', 'staff'] as $role) {
            $this->authenticate($this->actor($role));
            $this->putJson($path, ['quantity' => 0] + $data)->assertForbidden();
            $this->patchJson("$path/status", ['is_active' => false])->assertForbidden();
            $this->postJson('/api/v1/parts', ['name' => 'Other'] + $data)->assertForbidden();
        }
        $this->assertDatabaseCount('spare_parts', 1);
        $this->assertDatabaseHas('spare_parts', ['id' => $id, 'is_active' => true] + $data);
    }
}
