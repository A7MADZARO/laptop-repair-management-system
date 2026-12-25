<?php
namespace App\Http\Controllers;
use App\Models\{RepairOrder,Device,User,OrderStatusHistory};
use App\Domain\OrderState;
use App\Events\OrderStatusChanged;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class OrderController {
 private function staff($u):bool{return in_array($u->role,['staff','manager'],true);}
 private function scope(Request $r){$q=RepairOrder::query()->with('device');$u=$r->user();if($u->role==='customer')$q->whereHas('device',fn($d)=>$d->where('customer_id',$u->id));if($u->role==='technician')$q->where(fn($x)=>$x->where('technician_id',$u->id)->orWhere(fn($y)=>$y->whereNull('technician_id')->where('status','Received')));return $q;}
 public function index(Request $r){$q=$this->scope($r);if($r->filled('status'))$q->where('status',OrderState::normalize($r->status));if($r->filled('technician_id'))$q->where('technician_id',$r->integer('technician_id'));if($r->filled('search')){$term='%'.$r->search.'%';$q->where(fn($x)=>$x
     ->when($r->user()->role !== 'customer', fn($orders) =>
       $orders->whereHas('device.customer', fn($customer) =>
         $customer->where(fn($identity) => $identity->where('phone', 'like', $term)
             ->orWhere('name', 'like', $term))))
     ->orWhere('order_number','like',$term)->orWhereHas('device',fn($d)=>$d->where('serial_number','like',$term)->orWhere('brand','like',$term)->orWhere('model','like',$term)));}if($r->boolean('unassigned'))$q->whereNull('technician_id');$page=$q->latest('id')->paginate(max(1,min(100,$r->integer('per_page',20))));return ['data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'total'=>$page->total(),'last_page'=>$page->lastPage()]];}
 public function show(Request $r,int $id){$o=$this->scope($r)->with('invoice')->findOrFail($id);if($r->user()->role!=='customer'){$o->notes=DB::table('order_notes')
   ->join('users','users.id','=','order_notes.technician_id')
   ->where('order_notes.order_id',$id)
   ->orderByDesc('order_notes.created_at')->orderByDesc('order_notes.id')
   ->get(['order_notes.*','users.name as technician_name']);$o->parts=DB::table('order_parts')->where('order_id',$id)->get();$o->services=DB::table('order_services')->where('order_id',$id)->get();}$actor=$r->user();
 $o->allowed_transitions=array_values(array_filter(OrderState::for($o->status)->next(),function($to)use($actor,$o){
   if($to==='Received')return $this->staff($actor);
   if($to==='Cancelled')return $this->staff($actor)||($actor->role==='customer'&&$o->status==='Booked');
   if($to==='Delivered')return $this->staff($actor)&&$o->invoice?->status==='paid';
   return $actor->role==='technician'&&(int)$o->technician_id===(int)$actor->id;
 }));
 return ['data'=>$o];}
 public function devices(Request $r){$u=$r->user();$q=Device::query();if($u->role==='customer')$q->where('customer_id',$u->id);else{abort_unless($this->staff($u),403);if($r->filled('customer_id'))$q->where('customer_id',$r->customer_id);}return ['data'=>$q->get()];}
 public function store(Request $r){$u=$r->user();abort_unless($u->role==='customer'||$this->staff($u),403);$v=$r->validate(['customer_id'=>'nullable|integer|exists:users,id','device_id'=>'required_without:device|integer|exists:devices,id','device.brand'=>'required_without:device_id|string|max:255','device.model'=>'required_without:device_id|string|max:255','device.serial_number'=>'required_without:device_id|string|max:255','fault_description'=>'required|string|max:5000']);return DB::transaction(function()use($u,$v){$cid=$u->role==='customer'?$u->id:($v['customer_id']??null);abort_unless(User::where('id',$cid)->where('role','customer')->exists(),422);
   if (isset($v['device_id'])) {
     $d = Device::where('customer_id', $cid)->lockForUpdate()->findOrFail($v['device_id']);
   } else {
     $device = $v['device'];
     $serial = ['serial_number' => $device['serial_number']];
     // Use the unique serial index even when two bookings arrive together.
     Device::query()->lockForUpdate()->firstOrCreate($serial, [
       'customer_id' => $cid, 'brand' => $device['brand'], 'model' => $device['model'],
     ]);
     $d = Device::where($serial)->lockForUpdate()->firstOrFail();
     abort_if((int)$d->customer_id !== (int)$cid, 409, 'Serial number belongs to another customer.');
   }
   $open = RepairOrder::where('device_id', $d->id)
     ->whereNotIn('status', ['Delivered','Cancelled'])->lockForUpdate()->first();
   if ($open && $this->staff($u)) {
     return response()->json([
       'message' => 'Device already has an open order: '.$open->order_number,
       'order_number' => $open->order_number,
     ], 409);
   }
   // Only the owner reaches this branch. The serial ownership check above
   // must run before returning a number or link for an existing booking.
   if ($open) {
     return response()->json([
       'message' => 'This device already has an open order',
       'code' => 'DEVICE_HAS_OPEN_ORDER',
       'errors' => ['open_order_number' => [$open->order_number]],
       'order_number' => $open->order_number,
       'order_url' => '/api/v1/orders/'.$open->id,
     ], 409);
   }
   $online=$u->role==='customer';$o=RepairOrder::create(['order_number'=>'RO-'.Str::uuid(),'device_id'=>$d->id,'created_by'=>$u->id,'status'=>$online?'Booked':'Received','source'=>$online?'online':'walk_in','fault_description'=>$v['fault_description'],'received_at'=>$online?null:now()]);event(new OrderStatusChanged($o,null,$u->id));return response()->json(['data'=>$o],201);}, 3);}
 public function assign(Request $r,int $id){abort_unless($this->staff($r->user()),403);$v=$r->validate(['technician_id'=>'required|integer|exists:users,id']);abort_unless(User::where('id',$v['technician_id'])->where('role','technician')->where('is_active',true)->exists(),422,'Select an active technician');return DB::transaction(function()use($id,$v){$o=RepairOrder::lockForUpdate()->findOrFail($id);abort_if($o->status==='Booked',409,'Confirm the booking before assigning a technician');abort_if(in_array($o->status,['Delivered','Cancelled']),409,'This order is closed');$o->update($v);return ['data'=>$o];});}
 public function claim(Request $r,int $id){abort_unless($r->user()->role==='technician',403);return DB::transaction(function()use($r,$id){$o=RepairOrder::lockForUpdate()->findOrFail($id);
   if ($o->technician_id !== null) {
     return response()->json(['message'=>'Order already assigned','code'=>'ORDER_ALREADY_ASSIGNED'], 409);
   }
   abort_unless($o->status==='Received',409,'Only received orders can be claimed.');
   $o->update(['technician_id'=>$r->user()->id]);return ['data'=>$o];});}
 public function confirm(Request $r,int $id){return $this->change($r,$id,'Received');}
 public function cancel(Request $r,int $id){$r->validate(['reason'=>'required|string|max:2000']);return $this->change($r,$id,'Cancelled');}
 public function status(Request $r,int $id){$v=$r->validate(['status'=>'required|string']);$to=OrderState::normalize($v['status']);abort_if($to==='Cancelled',422,'Use cancellation endpoint');return $this->change($r,$id,$to);}
 private function change(Request $r, int $id, string $to)
 {
   return DB::transaction(function () use ($r, $id, $to) {
     $actor = $r->user();
     // Assignment is checked while holding the write lock. List and detail
     // reads keep their existing visibility rules, including customer scope.
     $technician = $actor->role === 'technician';
     $query = $technician ? RepairOrder::query() : $this->scope($r);
     $order = $query->lockForUpdate()->findOrFail($id);
     $assigned = $technician && (int)$order->technician_id === (int)$actor->id;
     if ($technician && !$assigned) {
       return response()->json([
         'message' => 'You are not allowed to perform this action',
         'code' => 'FORBIDDEN',
       ], 403);
     }

     $from = $order->status;
     if (!in_array($to, OrderState::for($from)->next(), true)) {
       return response()->json([
         'message' => 'Status change not allowed',
         'code' => 'INVALID_TRANSITION',
         'errors' => ['status' => ["$from cannot change to $to"]],
       ], 422);
     }
     if ($to === 'Cancelled') {
       abort_unless($this->staff($actor) || ($actor->role === 'customer' && $from === 'Booked'), 403);
       $order->cancel_reason = $r->reason;
     } elseif ($to === 'Received' || $to === 'Delivered') {
       abort_unless($this->staff($actor), 403);
       if ($to === 'Delivered') {
         abort_unless($order->invoice()->where('status', 'paid')->exists(), 409, 'Invoice unpaid');
       } else {
         $order->received_at = now();
       }
     } else {
       abort_unless($assigned, 403);
                // Items are locked once Ready, and an invoice needs at least one line.
                abort_if($to === 'Ready' && !$this->hasItems($id), 409, 'Add a part or a service before marking the order Ready');
     }
     $order->status = $to;
     $order->updated_at = now();
     $order->save();
     event(new OrderStatusChanged($order, $from, $actor->id));
     return ['data'=>$order];
   });
 }
    private function hasItems(int $id): bool
    {
        return DB::table('order_parts')->where('order_id', $id)->exists()
            || DB::table('order_services')->where('order_id', $id)->exists();
    }

 public function history(Request $r,int $id){$this->scope($r)->findOrFail($id);return ['data'=>OrderStatusHistory::where('order_id',$id)->orderBy('changed_at')->get()];}
}
