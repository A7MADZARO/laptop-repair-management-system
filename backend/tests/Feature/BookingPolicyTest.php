<?php

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/OrderContractCase.php';

final class BookingPolicyTest extends OrderContractCase
{
    public function test_configured_cutoff_is_inclusive_and_second_run_is_safe(): void
    {
        $this->freezeSecond();
        $customer = $this->actor('customer');
        // A shorter period than the three-day default catches ignored settings.
        DB::table('settings')->updateOrInsert(['key' => 'booking_expiry_days'], ['value' => '2']);
        $cutoff = now()->subDays(2);
        $due = $this->orderFor($customer, 'Booked', ['created_at' => $cutoff]);
        $fresh = $this->orderFor($customer, 'Booked', ['created_at' => $cutoff->copy()->addSecond()]);
        $confirmed = $this->orderFor($customer, 'Received', ['created_at' => now()->subDays(4)]);

        foreach ([1, 2] as $run) {
            $this->artisan('bookings:auto-cancel')->assertSuccessful();
            $this->assertSame('Cancelled', $due->refresh()->status);
            $this->assertSame('Booking expired', $due->cancel_reason);
            $this->assertSame('Booked', $fresh->refresh()->status);
            $this->assertSame('Received', $confirmed->refresh()->status);
            $this->assertDatabaseCount('order_status_history', 1);
            $this->assertDatabaseHas('order_status_history', [
                'order_id' => $due->id, 'from_status' => 'Booked', 'to_status' => 'Cancelled', 'changed_by' => null,
            ]);
            $this->assertDatabaseCount('email_notifications', 1);
            $this->assertDatabaseHas('email_notifications', [
                'order_id' => $due->id, 'order_status' => 'Cancelled', 'status' => 'queued',
            ]);
        }
    }

    public function test_manager_settings_persist_and_rejected_changes_do_not_overwrite_them(): void
    {
        $url = '/api/v1/settings';
        $this->authenticate($this->actor('manager'));
        $values = ['inspection_fee' => '19.95', 'booking_expiry_days' => '7'];
        foreach ($values as $key => $value) {
            $this->putJson("$url/$key", ['value' => $value])->assertOk();
            $this->assertDatabaseHas('settings', compact('key', 'value'));
        }
        $invalid = [
            'inspection_fee' => [-0.01, '100000000.00', 'free', null],
            'booking_expiry_days' => [0, 366, 1.5, null],
        ];
        foreach ($invalid as $key => $attempts) {
            foreach ($attempts as $bad) {
                $this->putJson("$url/$key", ['value' => $bad])->assertUnprocessable()->assertJsonValidationErrors('value');
                $this->assertDatabaseHas('settings', ['key' => $key, 'value' => $values[$key]]);
            }
        }
        $this->putJson("$url/other", ['value' => 10])->assertNotFound();
        $this->assertDatabaseMissing('settings', ['key' => 'other']);

        $this->authenticate($this->actor('staff'));
        foreach ($values as $key => $value) {
            $this->putJson("$url/$key", ['value' => 12])->assertForbidden();
            $this->getJson($url)->assertOk()->assertJsonFragment(compact('key', 'value'));
            $this->assertDatabaseHas('settings', compact('key', 'value'));
        }

        $order = $this->orderFor($this->actor('customer'), 'Unrepairable');
        $this->postJson("/api/v1/orders/{$order->id}/invoice")->assertCreated()
            ->assertJsonPath('data.total_amount', '19.95')->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.item_type', 'inspection_fee');
    }
}
