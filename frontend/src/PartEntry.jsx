import React, { useState, useEffect } from 'react';
export function PartEntry({ api, tr, label, selected, token, load, refreshOrder }) {
  const [parts, setParts] = useState(null);
  const [partId, setId] = useState('');
  const [qty, setQty] = useState('1');
  const [attempt, retry] = useState(0);
  const [saving, setSaving] = useState(false);
  const [failed, fail] = useState(false);
  const [conflict, setConflict] = useState(false);
  useEffect(() => {
    const controller = new AbortController();
    fail(false);
    setParts(null);
    fetch('/api/v1/parts', {
      headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
      signal: controller.signal,
    })
      .then(async (res) => {
        if (!res.ok) throw Error();
        return (await res.json()).data;
      })
      .then((data) => setParts(data.filter((p) => Number(p.is_active) === 1)))
      .catch((err) => {
        if (err.name !== 'AbortError') fail(true);
      });
    return () => controller.abort();
  }, [token, attempt, selected.parts?.length]);
  const part = parts?.find((x) => String(x.id) === partId);
  const short = conflict || (part && Number(qty) > Number(part.quantity));
  const canWait = selected.allowed_transitions?.includes('Waiting for Part');
  async function send(wait) {
    setSaving(true);
    try {
      const path = 'orders/' + selected.id;
      if (wait) {
        await api(path + '/status', 'PATCH', { status: 'Waiting for Part' });
        await load();
      } else {
        await api(path + '/parts', 'POST', { part_id: part.id, quantity: Number(qty) });
        setId('');
        setQty('1');
      }
      setConflict(false);
      await refreshOrder();
    } catch (e) {
      if (!wait && /insufficient stock/i.test(e.message)) {
        setConflict(true);
        retry((a) => a + 1);
      }
    } finally {
      setSaving(false);
    }
  }
  if (failed)
    return (
      <button type="button" onClick={() => retry((a) => a + 1)}>
        {tr('Retry loading parts', 'إعادة تحميل القطع')}
      </button>
    );
  if (!parts) return <span role="status">{tr('Loading parts…', 'تحميل القطع…')}</span>;
  if (!parts.length) return <p>{tr('No active parts.', 'لا توجد قطع نشطة.')}</p>;
  return (
    <>
      <label className="field">
        <span>{tr('Spare part', 'قطعة الغيار')}</span>
        <select
          name="part_id"
          required
          disabled={saving}
          value={partId}
          onChange={(e) => {
            setId(e.target.value);
            setConflict(false);
          }}
        >
          <option value="">{tr('Choose a part', 'اختر قطعة')}</option>
          {parts.map((p) => (
            <option key={p.id} value={p.id}>
              {p.name} · #{p.id}
            </option>
          ))}
        </select>
      </label>
      <label className="field">
        <span>{label('quantity')}</span>
        <input
          name="quantity"
          type="number"
          min="1"
          step="1"
          value={qty}
          disabled={saving}
          onChange={(e) => {
            setQty(e.target.value);
            setConflict(false);
          }}
          required
        />
      </label>
      {part && (
        <span>
          {tr('Unit price', 'سعر الوحدة')} {Number(part.unit_price).toFixed(2)} ·{' '}
          {tr('Available', 'المتاح')} {part.quantity}
        </span>
      )}
      <button
        type="button"
        disabled={!part || saving || short || !Number.isInteger(Number(qty)) || Number(qty) < 1}
        onClick={() => send(false)}
      >
        {tr('Add part to order', 'إضافة قطعة للطلب')}
      </button>
      {short && (
        <>
          <span role="alert">{tr('Insufficient stock', 'المخزون غير كافٍ')}</span>
          {canWait && (
            <button type="button" disabled={saving} onClick={() => send(true)}>
              {tr('Set Waiting for Part', 'تغيير الحالة إلى بانتظار قطعة')}
            </button>
          )}
        </>
      )}
    </>
  );
}
