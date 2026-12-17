<?php
namespace App\Listeners;
use App\Events\OrderStatusChanged;
use App\Models\EmailNotification;
class QueueStatusEmail {public function handle(OrderStatusChanged $e):void {$u=$e->order->device->customer;if($u->email) EmailNotification::create(['user_id'=>$u->id,'order_id'=>$e->order->id,'order_status'=>$e->order->status,'type'=>'status_change','status'=>'queued','attempts'=>0]);}}
