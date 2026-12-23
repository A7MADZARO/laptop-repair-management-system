<?php

use App\Events\OrderStatusChanged;
use App\Listeners\QueueStatusEmail;
use App\Listeners\RecordOrderHistory;

require_once __DIR__.'/OrderContractCase.php';

final class OrderListenerTest extends OrderContractCase
{
    public function test_history_records_one_transition_with_actor_and_time(): void
    {
        $this->freezeSecond();
        $order = $this->orderFor($this->actor('customer'), 'Under Diagnosis');
        $actor = $this->actor('technician');
        (new RecordOrderHistory())->handle(new OrderStatusChanged($order, 'Received', $actor->id));

        $this->assertDatabaseCount('order_status_history', 1);
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id, 'from_status' => 'Received', 'to_status' => 'Under Diagnosis',
            'changed_by' => $actor->id, 'changed_at' => now()->toDateTimeString(),
        ]);
        $this->assertDatabaseCount('email_notifications', 0);
    }

    public function test_queued_email_keeps_the_status_at_event_time(): void
    {
        $customer = $this->actor('customer');
        $order = $this->orderFor($customer, 'Ready');
        (new QueueStatusEmail())->handle(new OrderStatusChanged($order, 'Under Repair', null));
        $order->update(['status' => 'Delivered']);

        $this->assertDatabaseCount('email_notifications', 1);
        $this->assertDatabaseHas('email_notifications', [
            'user_id' => $customer->id, 'order_id' => $order->id, 'order_status' => 'Ready',
            'status' => 'queued', 'type' => 'status_change', 'attempts' => 0, 'sent_at' => null,
        ]);
        $this->assertDatabaseCount('order_status_history', 0);
    }

    public function test_customer_without_email_has_no_queued_notification(): void
    {
        $customer = $this->actor('customer');
        $customer->update(['email' => null]);
        $order = $this->orderFor($customer, 'Received');
        (new QueueStatusEmail())->handle(new OrderStatusChanged($order, 'Booked', null));

        $this->assertDatabaseCount('email_notifications', 0);
    }
}
