<?php
namespace App\Listeners;
use App\Events\OrderStatusChanged;
use App\Models\OrderStatusHistory;
class RecordOrderHistory {public function handle(OrderStatusChanged $e):void {OrderStatusHistory::create(['order_id'=>$e->order->id,'from_status'=>$e->from,'to_status'=>$e->order->status,'changed_by'=>$e->actor,'changed_at'=>now()]);}}
