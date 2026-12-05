<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class InvoiceController {
 private function staff(Request $r){abort_unless(in_array($r->user()->role,['staff','manager']),403);}
 public function issue(Request $r,int $id){$this->staff($r);return DB::transaction(function()use($r,$id){
 $o=DB::table('repair_orders')->lockForUpdate()->find($id);abort_unless($o,404);
 abort_if(DB::table('invoices')->where('order_id',$id)->exists(),409,'Invoice exists');
 $s=strtolower(str_replace(' ','_',$o->status));$repair=$s==='ready';
 $diagnosed=DB::table('order_status_history')->where('order_id',$id)->whereIn('to_status',['Under Diagnosis','under_diagnosis'])->exists();
 abort_unless($repair||$s==='unrepairable'||($s==='cancelled'&&$diagnosed),422);
 $lines=[];
 if($repair){
 foreach(DB::table('order_parts')->join('spare_parts','spare_parts.id','=','order_parts.part_id')->where('order_id',$id)->select('spare_parts.name','order_parts.quantity','order_parts.unit_price')->get() as $p)$lines[]=['item_type'=>'part','description'=>$p->name,'quantity'=>$p->quantity,'unit_price'=>$p->unit_price];
 foreach(DB::table('order_services')->leftJoin('services','services.id','=','order_services.service_id')->where('order_id',$id)->select('services.name','order_services.custom_name','order_services.price')->get() as $s)$lines[]=['item_type'=>'service','description'=>$s->custom_name??$s->name,'quantity'=>1,'unit_price'=>$s->price];
 }else{$lines[]=['item_type'=>'inspection_fee','description'=>'Inspection fee','quantity'=>1,'unit_price'=>DB::table('settings')->where('key','inspection_fee')->value('value')??0];}
 abort_unless(count($lines),422,'Invoice requires items');
 $cents=0;foreach($lines as $line)$cents+=(int)round((float)$line['unit_price']*100)*$line['quantity'];
 $key=DB::table('invoices')->insertGetId(['invoice_number'=>'INV-'.Str::uuid(),'order_id'=>$id,'type'=>$repair?'repair':'inspection','total_amount'=>number_format($cents/100,2,'.',''),'status'=>'unpaid','issued_by'=>$r->user()->id,'issued_at'=>now()]);
 foreach($lines as $line)DB::table('invoice_items')->insert($line+['invoice_id'=>$key]);
 return response()->json(['data'=>$this->detail($r,$key)],201);
 });}
 private function detail(Request $r,int $id){$i=DB::table('invoices')->find($id);abort_unless($i,404);if($r->user()->role==='customer'){abort_unless(DB::table('repair_orders')->join('devices','devices.id','=','repair_orders.device_id')->where('repair_orders.id',$i->order_id)->where('devices.customer_id',$r->user()->id)->exists(),403);}else $this->staff($r);$i->items=DB::table('invoice_items')->where('invoice_id',$id)->get();return $i;}
 public function show(Request $r,int $id){return ['data'=>$this->detail($r,$id)];}
 public function pay(Request $r,int $id){$this->staff($r);return DB::transaction(function()use($r,$id){$i=DB::table('invoices')->lockForUpdate()->find($id);abort_unless($i,404);abort_unless($i->status==='unpaid',409);DB::table('invoices')->where('id',$id)->update(['status'=>'paid','paid_by'=>$r->user()->id,'paid_at'=>now()]);return ['data'=>$this->detail($r,$id)];});}
 public function settings(Request $r){$this->staff($r);return ['data'=>DB::table('settings')->get()];}
 public function updateSetting(Request $r,string $key){abort_unless($r->user()->role==='manager',403);abort_unless(in_array($key,['inspection_fee','booking_expiry_days']),404);$v=$r->validate(['value'=>$key==='inspection_fee'?'required|numeric|min:0|max:99999999.99':'required|integer|min:1|max:365']);DB::table('settings')->updateOrInsert(['key'=>$key],['value'=>(string)$v['value']]);return ['data'=>['key'=>$key,'value'=>$v['value']]];}
 public function report(Request $r,string $type){if($r->query('format')==='pdf'){ $r->query->remove('format'); return (new ExportController())->report($r,$type); }abort_unless($r->user()->role==='manager',403);$v=$r->validate(['from'=>'nullable|date','to'=>'nullable|date|after_or_equal:from']);if($type==='stock')return ['data'=>DB::table('spare_parts')->get()];abort_unless(in_array($type,['orders','revenue']),404);$q=DB::table($type==='orders'?'repair_orders':'invoices');$date=$type==='orders'?'created_at':'paid_at';if(isset($v['from']))$q->whereDate($date,'>=',$v['from']);if(isset($v['to']))$q->whereDate($date,'<=',$v['to']);if($type==='orders')return ['data'=>$q->selectRaw('status, count(*) as total')->groupBy('status')->get()];return ['data'=>$q->where('status','paid')->selectRaw('type, count(*) as paid_invoices, sum(total_amount) as revenue')->groupBy('type')->get()];}
}
