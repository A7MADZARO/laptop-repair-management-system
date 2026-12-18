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
 public function report(Request $r, string $type)
 {
    return $r->query('format') === 'pdf'
        ? (new ExportController())->report($r, $type)
        : $this->reportData($r, $type);
 }

 public function reportData(Request $r, string $type): array
 {
    abort_unless($r->user()->role === 'manager', 403);
    abort_unless(in_array($type, ['orders','revenue','stock'], true), 404);
    $dates = $r->validate([
        'from' => 'nullable|date_format:Y-m-d',
        'to' => 'nullable|date_format:Y-m-d'.($r->filled('from') ? '|after_or_equal:from' : ''),
    ]);
    if ($type === 'stock') {
        $parts = DB::table('spare_parts')->where('is_active', true)
            ->orderBy('id')->select('spare_parts.*')
            ->selectRaw('quantity * unit_price AS stock_value, quantity = 0 AS out_of_stock')->get();
        foreach ($parts as $part) {
            $part->out_of_stock = (bool)$part->out_of_stock;
        }
        return ['data'=>$parts, 'summary'=>[
            'stock_value'=>$this->moneySum($parts, 'stock_value'),
            'out_of_stock'=>$parts->where('out_of_stock', true)->count(),
        ]];
    }

    $orders = $type === 'orders';
    $query = DB::table($orders ? 'repair_orders' : 'invoices');
    $date = $orders ? 'created_at' : 'paid_at';
    if (isset($dates['from'])) {
        $query->where($date, '>=', $dates['from']);
    }
    if (isset($dates['to'])) {
        $query->where($date, '<', date('Y-m-d', strtotime($dates['to'].' +1 day')));
    }
    if (!$orders) {
        $rows = $query->where('status','paid')->whereNotNull('paid_at')
            ->selectRaw('type, COUNT(*) AS paid_invoices, SUM(total_amount) AS revenue')
            ->groupBy('type')->orderBy('type')->get();
        return ['data'=>$rows, 'summary'=>[
            'paid_invoices'=>$rows->sum('paid_invoices'),
            'revenue'=>$this->moneySum($rows, 'revenue'),
        ]];
    }

    // One row per device intake. Waiting for customer pickup is excluded.
    $ready = DB::table('order_status_history')->where('to_status','Ready')
        ->selectRaw('order_id, MIN(changed_at) AS ready_at')->groupBy('order_id');
    $duration = 'CASE WHEN ready_at >= received_at THEN TIMESTAMPDIFF(SECOND, received_at, ready_at) END';
    $rows = $query->leftJoinSub($ready, 'completion', 'completion.order_id', '=', 'repair_orders.id')
        ->selectRaw("status, COUNT(*) AS total, COUNT($duration) AS samples, SUM($duration) AS seconds")
        ->groupBy('status')->orderBy('status')->get();
    $hours = fn($seconds, $count) => $count ? round($seconds / $count / 3600, 2) : null;
    $summary = ['total'=>$rows->sum('total'),
        'average_repair_time'=>$hours($rows->sum('seconds'), $rows->sum('samples'))];
    foreach ($rows as $row) {
        $row->average_repair_time = $hours($row->seconds, $row->samples);
        unset($row->seconds, $row->samples);
    }
    return ['data'=>$rows, 'summary'=>$summary];
 }

 private function moneySum($rows, string $key): string
 {
    // MySQL returns DECIMAL(…,2) values as strings. Sum whole cents.
    $cents = $rows->sum(fn($row) => (int)str_replace('.', '', $row->$key));
    return intdiv($cents,100).'.'.str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
 }
}
