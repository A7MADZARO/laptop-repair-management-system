<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class ItemController {
 private function role(Request $r,array $roles){abort_unless(in_array($r->user()->role,$roles,true),403);}
 private function assignedOrder(Request $r, int $id)
 {
   $this->role($r, ['technician']);
   $order = DB::table('repair_orders')->where('id', $id)->lockForUpdate()->first();
   abort_unless($order, 404);
   abort_unless((int)$order->technician_id === (int)$r->user()->id, 403);
   return $order;
 }

 private function order(Request $r, int $id)
 {
   $o = $this->assignedOrder($r, $id);
   abort_unless(in_array($o->status, ['Under Diagnosis', 'Waiting for Part', 'Under Repair'], true), 409);
   abort_if(DB::table('invoices')->where('order_id', $id)->exists(), 409);
   return $o;
 }
 public function parts(Request $r){$this->role($r,['technician','staff','manager']);$q=DB::table('spare_parts');if($r->filled('search'))$q->where('name','like','%'.$r->search.'%');return ['data'=>$q->get()];}
 public function services(Request $r){$q=DB::table('services');if(in_array($r->user()->role,['customer','technician'],true))$q->where('is_active',true);return ['data'=>$q->get()];}

    public function savePart(Request $r, ?int $id = null)
    {
        $this->role($r, ['manager']);
        $v = $r->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('spare_parts', 'name')->ignore($id)],
            'quantity' => 'required|integer|min:0|max:1000000',
            'unit_price' => 'required|numeric|min:0|max:99999999.99',
        ]);
        return $this->save('spare_parts', $v, $id);
    }

    public function saveService(Request $r, ?int $id = null)
    {
        $this->role($r, ['manager']);
        $v = $r->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('services', 'name')->ignore($id)],
            'approx_price' => 'required|numeric|min:0|max:99999999.99',
            'is_active' => 'sometimes|boolean',
        ]);
        return $this->save('services', $v, $id);
    }

 private function save($table,$v,$id){if($id===null){$id=DB::table($table)->insertGetId($v+['is_active'=>true]);$status=201;}else{abort_unless(DB::table($table)->where('id',$id)->exists(),404);DB::table($table)->where('id',$id)->update($v);$status=200;}return response()->json(['data'=>DB::table($table)->find($id)],$status);}
 public function partStatus(Request $r,int $id){$this->role($r,['manager']);return $this->save('spare_parts',$r->validate(['is_active'=>'required|boolean']),$id);}
 public function addPart(Request $r,int $id){$v=$r->validate(['part_id'=>'required|integer','quantity'=>'required|integer|min:1']);return DB::transaction(function()use($r,$id,$v){$this->order($r,$id);$p=DB::table('spare_parts')->lockForUpdate()->find($v['part_id']);abort_unless($p&&$p->is_active,422);abort_if($p->quantity<$v['quantity'],409,'Insufficient stock');DB::table('spare_parts')->where('id',$p->id)->decrement('quantity',$v['quantity']);$key=DB::table('order_parts')->insertGetId($v+['order_id'=>$id,'unit_price'=>$p->unit_price]);return response()->json(['data'=>DB::table('order_parts')->find($key)],201);});}
 public function removePart(Request $r,int $id,int $item){return DB::transaction(function()use($r,$id,$item){$this->order($r,$id);$p=DB::table('order_parts')->where('order_id',$id)->lockForUpdate()->find($item);abort_unless($p,404);DB::table('spare_parts')->where('id',$p->part_id)->increment('quantity',$p->quantity);DB::table('order_parts')->where('id',$item)->delete();return response()->noContent();});}
 public function note(Request $r, int $id)
 {
   $v = $r->validate(['note'=>'required|string|max:5000']);
   return DB::transaction(function () use ($r, $id, $v) {
     $order = $this->assignedOrder($r, $id);
     abort_if(in_array($order->status, ['Delivered','Cancelled'], true), 409, 'Order is closed');
     $key = DB::table('order_notes')->insertGetId($v + [
       'order_id'=>$id, 'technician_id'=>$r->user()->id, 'created_at'=>now(),
     ]);
     $note = DB::table('order_notes')->find($key);
     $note->technician_name = $r->user()->name;
     return response()->json(['data'=>$note],201);
   });
 }
 public function addService(Request $r,int $id){$v=$r->validate(['service_id'=>'nullable|required_without:custom_name|integer|exists:services,id','custom_name'=>'nullable|required_without:service_id|string|max:255','price'=>'required|numeric|min:0','price_note'=>'nullable|string']);return DB::transaction(function()use($r,$id,$v){$this->order($r,$id);if (isset($v['service_id'])) {
     $service = DB::table('services')->where('id', $v['service_id'])->lockForUpdate()->first();
     abort_unless($service && $service->is_active, 422, 'Select an active service');
 }$key=DB::table('order_services')->insertGetId($v+['order_id'=>$id,'added_by'=>$r->user()->id]);return response()->json(['data'=>DB::table('order_services')->find($key)],201);});}
 public function removeService(Request $r,int $id,int $item){return DB::transaction(function()use($r,$id,$item){$this->order($r,$id);abort_unless(DB::table('order_services')->where('order_id',$id)->where('id',$item)->delete(),404);return response()->noContent();});}
 public function editService(Request $r,int $id,int $item){$v=$r->validate(['price'=>'required|numeric|min:0','price_note'=>'nullable|string']);return DB::transaction(function()use($r,$id,$item,$v){if($r->user()->role==='technician')$this->order($r,$id);else{$this->role($r,['staff','manager']);abort_unless(DB::table('repair_orders')->lockForUpdate()->find($id),404);abort_if(DB::table('invoices')->where('order_id',$id)->exists(),409);}$q=DB::table('order_services')->where('order_id',$id)->where('id',$item);abort_unless($q->exists(),404);$q->update($v);return ['data'=>$q->first()];});}
}
