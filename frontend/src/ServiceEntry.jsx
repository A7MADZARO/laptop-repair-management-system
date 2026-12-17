import React, { useEffect, useState } from 'react';
export function ServiceEntry({ orderId, token, api, refreshOrder, label, tr }) {
  const [catalog, setCatalog] = useState([]);
  const [selection, select] = useState('custom');
  const [price, setPrice] = useState('');
  const [failed, fail] = useState(false);
  const [saving, save] = useState(false);
  const [attempt, retry] = useState(0);
  useEffect(() => {
    const controller = new AbortController();
    fail(false);
    fetch('/api/v1/services', {
      headers: { Authorization: 'Bearer ' + token, Accept: 'application/json' },
      signal: controller.signal,
    })
      .then(async (r) => {
        if (!r.ok) throw Error();
        return (await r.json()).data;
      })
      .then((data) => setCatalog(data.filter((s) => Number(s.is_active) === 1)))
      .catch((err) => {
        if (err.name !== 'AbortError') fail(true);
      });
    return () => controller.abort();
  }, [token, attempt]);
  function choose(id) {
    select(id);
    const service = catalog.find((s) => String(s.id) === id);
    setPrice(String(service?.approx_price ?? ''));
  }
  async function add(e) {
    e.preventDefault();
    const form = e.currentTarget;
    const values = new FormData(form);
    const item =
      selection === 'custom'
        ? { custom_name: values.get('custom_name').trim() }
        : { service_id: Number(selection) };
    save(true);
    try {
      await api('orders/' + orderId + '/services', 'POST', {
        ...item,
        price: Number(price),
        price_note: values.get('price_note').trim(),
      });
      form.reset();
      choose('custom');
      await refreshOrder();
    } catch {
      /* The order request displays validation errors. */
    } finally {
      save(false);
    }
  }
  return (
    <form onSubmit={add}>
      <label className="field">
        <span>{tr('Service', 'الخدمة')}</span>
        <select
          name="service_id"
          value={selection}
          disabled={saving}
          onChange={(e) => choose(e.target.value)}
        >
          <option value="custom">{tr('Custom service', 'خدمة مخصصة')}</option>
          {catalog.map((s) => (
            <option value={s.id} key={s.id}>
              {s.name}
            </option>
          ))}
        </select>
      </label>
      {failed && (
        <button type="button" onClick={() => retry((a) => a + 1)}>
          {tr('Retry loading catalog', 'إعادة تحميل الكتالوج')}
        </button>
      )}
      {selection === 'custom' && (
        <label className="field">
          <span>{tr('Service name', 'اسم الخدمة')}</span>
          <input name="custom_name" pattern=".*\S.*" required />
        </label>
      )}
      <label className="field">
        <span>{label('price')}</span>
        <input
          name="price"
          type="number"
          min="0"
          step="0.01"
          required
          value={price}
          onChange={(e) => setPrice(e.target.value)}
        />
      </label>
      <label className="field">
        <span>{label('price_note')}</span>
        <input name="price_note" />
      </label>
      <button disabled={saving}>{tr('Add service', 'إضافة خدمة')}</button>
    </form>
  );
}
