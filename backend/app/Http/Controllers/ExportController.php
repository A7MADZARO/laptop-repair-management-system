<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Dompdf\Dompdf;
class ExportController {
 private function pdf(string $title,array $headers,array $rows,string $filename){
 $e=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $html='<html><meta charset="utf-8"><style>body{font-family:DejaVu Sans;font-size:11px}table{width:100%;border-collapse:collapse}td,th{border:1px solid #aaa;padding:8px}th{background:#eee}</style><h1>'.$e($title).'</h1><table><thead><tr>';
 foreach($headers as $h)$html.='<th>'.$e($h).'</th>';
 $html.='</tr></thead><tbody>';
 foreach($rows as $row){$html.='<tr>';foreach($row as $v)$html.='<td>'.$e($v).'</td>';$html.='</tr>';}
 $pdf=new Dompdf();$pdf->loadHtml($html.'</tbody></table></html>');$pdf->setPaper('A4');$pdf->render();
 return response($pdf->output(),200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="'.$filename.'"']);
 }
 public function invoice(Request $r,int $id){
 $i=(new InvoiceController())->show($r,$id)['data'];
 $rows=[];foreach($i->items as $line)$rows[]=[$line->description,$line->quantity,$line->unit_price,number_format($line->quantity*$line->unit_price,2)];
 $rows[]=['Total','','',$i->total_amount];
 return $this->pdf('Invoice '.$i->invoice_number.' | '.$i->status,['Description','Quantity','Unit price','Amount'],$rows,'invoice-'.$id.'.pdf');
 }
 public function report(Request $r,string $type){
 $data=(new InvoiceController())->report($r,$type)['data'];
 $rows=collect($data)->map(fn($row)=>(array)$row)->all();
 $headers=$rows?array_keys(reset($rows)):['No records'];
 return $this->pdf(ucfirst($type).' report',$headers,$rows,'report-'.$type.'.pdf');
 }
}
