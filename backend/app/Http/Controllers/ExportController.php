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
 public function report(Request $r,string $type){
 $data=(new InvoiceController())->report($r,$type)['data'];
 $rows=collect($data)->map(fn($row)=>(array)$row)->all();
 $headers=$rows?array_keys(reset($rows)):['No records'];
 $ar=$r->getPreferredLanguage(['en','ar'])==='ar';$labels=['status'=>'الحالة','total'=>'المجموع','type'=>'النوع','paid_invoices'=>'الفواتير المدفوعة','revenue'=>'الإيرادات','name'=>'الاسم','quantity'=>'الكمية','unit_price'=>'سعر الوحدة','is_active'=>'نشط','id'=>'المعرف','No records'=>'لا توجد سجلات'];if($ar)$headers=array_map(fn($h)=>$labels[$h]??$h,$headers);return $this->pdf($ar?(['orders'=>'تقرير الطلبات','revenue'=>'تقرير الإيرادات','stock'=>'تقرير المخزون'][$type]??$type):ucfirst($type).' report',$headers,$rows,'report-'.$type.'.pdf',$ar);
 }
}
