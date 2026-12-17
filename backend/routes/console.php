<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Models\RepairOrder;
use App\Events\OrderStatusChanged;
Artisan::command('bookings:auto-cancel',function(){
 $days=max(1,(int)(DB::table('settings')->where('key','booking_expiry_days')->value('value')??3));
 RepairOrder::whereIn('status',['Booked','booked'])->where('created_at','<=',now()->subDays($days))->chunkById(100,function($orders){
 foreach($orders as $order)DB::transaction(function()use($order){
 $o=RepairOrder::lockForUpdate()->find($order->id);
 if(!$o||strtolower($o->status)!=='booked')return;
 $from=$o->status;$o->status=$from==='Booked'?'Cancelled':'cancelled';$o->cancel_reason='Booking expired';$o->updated_at=now();$o->save();event(new OrderStatusChanged($o,$from,null));
 });
 });
});
Artisan::command('notifications:send',function(){
 DB::table('email_notifications')->where('type','status_change')->where('status','queued')->where('attempts','<',3)->orderBy('id')->chunkById(100,function($rows){
 foreach($rows as $row)DB::transaction(function()use($row){
 $n=DB::table('email_notifications')->lockForUpdate()->find($row->id);
 if(!$n||$n->status!=='queued'||$n->attempts>=3)return;
 $u=DB::table('users')->find($n->user_id);$o=DB::table('repair_orders')->find($n->order_id);
 $attempt=$n->attempts+1;
 try{if(!$u?->email||!$o)throw new RuntimeException('Missing recipient or order');
 // Legacy queued rows predate the status snapshot.
 $state = \App\Domain\OrderState::normalize($n->order_status ?? $o->status);
 $number = $o->order_number;
 if ($u->preferred_language === 'ar') {
   $label = match ($state) {
     'Booked' => 'تم الحجز', 'Received' => 'تم الاستلام',
     'Under Diagnosis' => 'قيد الفحص', 'Waiting for Part' => 'بانتظار قطعة',
     'Under Repair' => 'قيد الصيانة', 'Ready' => 'جاهز للاستلام',
     'Unrepairable' => 'غير قابل للإصلاح', 'Delivered' => 'تم التسليم',
     'Cancelled' => 'ملغي', default => $state,
   };
   $subject = "تحديث طلب الصيانة $number";
   $body = "حالة طلب الصيانة $number هي $label.";
 } else {
   $subject = "Repair order update: $number";
   $body = "Repair order $number is now $state.";
 }
 Mail::raw($body, fn($m) => $m->to($u->email)->subject($subject));
 DB::table('email_notifications')->where('id',$n->id)->update(['status'=>'sent','attempts'=>$attempt,'sent_at'=>now()]);
 }catch(Throwable $e){DB::table('email_notifications')->where('id',$n->id)->update(['attempts'=>$attempt,'status'=>$attempt>=3?'failed':'queued']);report($e);}
 });
 });
});
Schedule::command('bookings:auto-cancel')->daily()->withoutOverlapping();
Schedule::command('notifications:send')->everyMinute()->withoutOverlapping();

Artisan::command('repair:initialize', function () {
    DB::table('settings')->insertOrIgnore([
        ['key' => 'inspection_fee', 'value' => '0'],
        ['key' => 'booking_expiry_days', 'value' => '3'],
    ]);
    if (DB::table('users')->where('role', 'manager')->exists()) {
        return;
    }
    $credentials = validator([
        'email' => env('INITIAL_MANAGER_EMAIL'),
        'password' => env('INITIAL_MANAGER_PASSWORD'),
    ], ['email' => 'required|email', 'password' => 'required|string|min:16'])->validate();
    App\Models\User::create([
        'name' => 'Manager',
        'email' => $credentials['email'],
        'role' => 'manager',
        'password_hash' => Illuminate\Support\Facades\Hash::make($credentials['password']),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
});
