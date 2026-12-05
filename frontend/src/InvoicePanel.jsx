import React,{useEffect,useState} from 'react';

export function InvoicePanel({invoice,token,staff,tr,pay,download}) {
  const [items,setItems]=useState(null);
  const [failed,setFailed]=useState(false);
  const [attempt,retry]=useState(0);
  const [paying,setPaying]=useState(false);
  useEffect(()=>{
    const c=new AbortController();
    setFailed(false);
    fetch('/api/v1/invoices/'+invoice.id,{headers:{Accept:'application/json',Authorization:'Bearer '+token},signal:c.signal})
      .then(async response=>{if(!response.ok)throw Error();const body=await response.json();if(!c.signal.aborted)setItems(body.data.items);})
      .catch(err=>{if(err.name!=='AbortError')setFailed(true);});
    return ()=>c.abort();
  },[invoice.id,token,attempt]);
  const money=n=>Number(n).toFixed(2);
  return <div className="invoice-panel">
    <h3>{invoice.type==='inspection'?tr('Inspection invoice','فاتورة فحص'):tr('Repair invoice','فاتورة صيانة')}</h3>
    <p dir="ltr">{invoice.invoice_number}</p>
    {failed?<button onClick={()=>retry(attempt+1)}>{tr('Retry loading items','إعادة تحميل البنود')}</button>:items?<table><thead><tr>{[tr('Item','البند'),tr('Quantity','الكمية'),tr('Unit price','سعر الوحدة'),tr('Amount','المبلغ')].map(h=><th key={h}>{h}</th>)}</tr></thead><tbody>{items.map(i=><tr key={i.id}><td>{i.item_type==='inspection_fee'?tr('Inspection fee','رسوم الفحص'):i.description}</td><td>{i.quantity}</td><td>{money(i.unit_price)}</td><td>{money(Math.round(Number(i.unit_price)*100)*i.quantity/100)}</td></tr>)}</tbody></table>:<p>{tr('Loading items…','تحميل البنود…')}</p>}
    <p><strong>{tr('Total','الإجمالي')} {money(invoice.total_amount)}</strong> · {invoice.status==='paid'?tr('Paid','مدفوعة'):tr('Unpaid','غير مدفوعة')}</p>
    <div className="invoice-actions"><button onClick={download}>{tr('Save PDF','حفظ PDF')}</button><button disabled={!items||failed} onClick={()=>window.print()}>{tr('Print invoice','طباعة الفاتورة')}</button>
    {staff&&invoice.status==='unpaid'&&<button disabled={paying} onClick={async()=>{setPaying(true);try{await pay();}catch{}finally{setPaying(false);}}}>{tr('Record payment','تسجيل الدفع')}</button>}</div>
  </div>;
}
