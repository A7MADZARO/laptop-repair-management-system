<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;
class ExportController {
 private function pdf(string $title,array $headers,array $rows,string $filename,bool $ar=false){
 $e=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 // Keep ISO dates in reading order inside Arabic headings.
 $heading = preg_replace('/\b\d{4}-\d{2}-\d{2}\b/', '<span dir="ltr" style="direction:ltr;unicode-bidi:embed">$0</span>', $e($title));
 $html='<html dir="'.($ar?'rtl':'ltr').'"><meta charset="utf-8"><style>body{font-family:DejaVu Sans;font-size:11px}table{width:100%;border-collapse:collapse}td,th{border:1px solid #aaa;padding:8px}th{background:#eee}</style><h1>'.$heading.'</h1><table><thead><tr>';
 foreach($headers as $h)$html.='<th>'.$e($h).'</th>';
 $html.='</tr></thead><tbody>';
 foreach($rows as $row){$html.='<tr>';foreach($row as $v)$html.='<td>'.$e($v).'</td>';$html.='</tr>';}
 $pdf=new Mpdf(['format'=>'A4','default_font'=>'dejavusans','tempDir'=>sys_get_temp_dir().'/repair-mpdf']);$pdf->SetTitle($title);$pdf->SetDirectionality($ar?'rtl':'ltr');$pdf->WriteHTML($html.'</tbody></table></html>');
 return response($pdf->Output('', 'S'),200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="'.$filename.'"']);
 }
 public function invoice(Request $r,int $id){
 $i=(new InvoiceController())->show($r,$id)['data'];
 $rows=[];foreach($i->items as $line)$rows[]=[$line->description,$line->quantity,$line->unit_price,number_format($line->quantity*$line->unit_price,2)];
 $ar=$r->getPreferredLanguage(['en','ar'])==='ar';$rows[]=[$ar?'المجموع':'Total','','',$i->total_amount];
 $issued = substr($i->issued_at, 0, 10);
 $dateLabel = $ar ? 'تاريخ الإصدار' : 'Issue date';
 return $this->pdf(($ar?'فاتورة ':'Invoice ').$i->invoice_number.' | '.($ar?($i->status==='paid'?'مدفوعة':'غير مدفوعة'):$i->status).' | '.$dateLabel.': '.$issued,$ar?['الوصف','الكمية','سعر الوحدة','المبلغ']:['Description','Quantity','Unit price','Amount'],$rows,'invoice-'.$id.'.pdf',$ar);
 }
 public function report(Request $r, string $type)
 {
    $report = (new InvoiceController())->reportData($r, $type);
    $ar = $r->getPreferredLanguage(['en','ar']) === 'ar';
    $labels = [
        'status'=>'الحالة','total'=>'العدد','type'=>'النوع','paid_invoices'=>'الفواتير المدفوعة',
        'revenue'=>'الإيرادات','name'=>'الاسم','quantity'=>'الكمية','unit_price'=>'سعر الوحدة',
        'is_active'=>'نشط','id'=>'المعرف','average_repair_time'=>'متوسط الإصلاح بالساعات',
        'stock_value'=>'قيمة المخزون','out_of_stock'=>'نفد المخزون',
        'Booked'=>'محجوز','Received'=>'مستلم','Under Diagnosis'=>'قيد الفحص','Waiting for Part'=>'بانتظار قطعة',
        'Under Repair'=>'قيد الصيانة','Ready'=>'جاهز','Unrepairable'=>'غير قابل للإصلاح',
        'Delivered'=>'تم التسليم','Cancelled'=>'ملغي','repair'=>'إصلاح','inspection'=>'فحص',
    ];
    $title = $ar ? ['orders'=>'تقرير الطلبات','revenue'=>'تقرير الإيرادات','stock'=>'تقرير المخزون'][$type]
                 : ucfirst($type).' report';
    if ($type !== 'stock' && ($r->filled('from') || $r->filled('to'))) {
        $title .= ' | '.($r->query('from') ?: '…').' — '.($r->query('to') ?: '…');
    }
    $data = $report['data'];
    $keys = $data->isEmpty() ? array_keys($report['summary']) : array_keys((array)$data->first());
    $headers = array_map(fn($key) => $ar ? $labels[$key] ?? $key :
        ($key === 'average_repair_time' ? 'Average repair time (hours)' : ucfirst(str_replace('_',' ', $key))), $keys);
    $rows = [];
    foreach ($data as $record) {
        $row = (array)$record;
        foreach (['status','type'] as $key) {
            if ($ar && isset($row[$key])) $row[$key] = $labels[$row[$key]] ?? $row[$key];
        }
        foreach (['is_active','out_of_stock'] as $key) {
            if (isset($row[$key])) $row[$key] = $row[$key] ? ($ar?'نعم':'Yes') : ($ar?'لا':'No');
        }
        $rows[] = $row;
    }
    if (!$rows) {
        $title .= $ar ? ' | لا توجد سجلات' : ' | No records';
    }
    $total = $ar ? 'المجموع' : 'Total';
    $rows[] = array_map(fn($key) => $report['summary'][$key] ??
        (in_array($key,['status','type','name'],true) ? $total : ''), $keys);
    return $this->pdf($title, $headers, $rows, 'report-'.$type.'.pdf', $ar);
 }
}
