import React, { useEffect, useRef, useState } from 'react';
import { Icon } from './icons';
import { RepairSteps, StatusBadge } from './OrderStatus';

const options = [
  [
    'screen',
    'Screen repair',
    'صيانة الشاشة',
    'Lines, flickering or a broken display',
    'خطوط أو وميض أو كسر في الشاشة',
  ],
  [
    'battery',
    'Battery and charging',
    'البطارية والشحن',
    'Short battery life or a charging fault',
    'نفاد سريع للبطارية أو مشكلة في الشحن',
  ],
  [
    'fan',
    'Cooling and cleaning',
    'التبريد والتنظيف',
    'Heat, fan noise or sudden shutdown',
    'ارتفاع الحرارة أو صوت المروحة أو انطفاء مفاجئ',
  ],
  [
    'memory',
    'Storage and memory',
    'التخزين والذاكرة',
    'Disk faults or a memory upgrade',
    'أعطال القرص أو ترقية الذاكرة',
  ],
  [
    'keyboard',
    'Keyboard repair',
    'صيانة لوحة المفاتيح',
    'Unresponsive keys or a faulty keyboard',
    'أزرار لا تستجيب أو لوحة مفاتيح تالفة',
  ],
  [
    'pulse',
    'Device diagnostics',
    'فحص الجهاز',
    'Find the cause of an unknown fault',
    'تحديد سبب عطل غير معروف',
  ],
];

export function ServiceDesk({ ar, user, token, book, login, label }) {
  const t = (en, arabic) => (ar ? arabic : en);
  const [mode, setMode] = useState('services'),
    [query, setQuery] = useState(''),
    [number, setNumber] = useState('');
  const [result, setResult] = useState(null),
    [message, setMessage] = useState(''),
    [loading, setLoading] = useState(false);
  const request = useRef(0);
  useEffect(() => {
    request.current++;
    setResult(null);
    setMessage('');
    setNumber('');
    setLoading(false);
  }, [token]);
  async function track(e) {
    e.preventDefault();
    if (!user) {
      login();
      return;
    }
    const seq = ++request.current;
    setLoading(true);
    setMessage('');
    setResult(null);
    const get = async (path) => {
      const response = await fetch('/api/v1/' + path, {
        headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
      });
      if (!response.ok) throw Error(t('Could not load this order.', 'تعذّر تحميل هذا الطلب.'));
      return response.json();
    };
    try {
      const term = number.trim();
      const orders = await get('orders?search=' + encodeURIComponent(term));
      const order = orders.data.find(
        (o) => String(o.order_number).toLowerCase() === term.toLowerCase()
      );
      if (!order)
        throw Error(
          t(
            'No matching order in your account. Enter the full order number.',
            'ما لقينا الطلب في حسابك. أدخل رقم الطلب كاملًا.'
          )
        );
      const history = await get('orders/' + order.id + '/history');
      if (seq === request.current) setResult({ order, history: history.data });
    } catch (err) {
      if (seq === request.current) setMessage(err.message);
    } finally {
      if (seq === request.current) setLoading(false);
    }
  }
  const filtered = options.filter((item) =>
    item.slice(1).join(' ').toLowerCase().includes(query.trim().toLowerCase())
  );
  return (
    <div className="desk">
      <div className="desk-head">
        <div>
          <h2>{t('Repair centre', 'مركز الصيانة')}</h2>
          <p>
            {t(
              'Choose a service or follow an existing repair.',
              'اختَر الخدمة المناسبة لجهازك أو تابع طلب صيانة سابق.'
            )}
          </p>
        </div>
        <div className="desk-tabs">
          {[
            ['services', 'Repair services', 'خدمات الصيانة'],
            ['track', 'Track a repair', 'تتبّع طلب'],
          ].map(([key, en, arabic]) => (
            <button
              type="button"
              key={key}
              aria-pressed={mode === key}
              onClick={() => setMode(key)}
            >
              {t(en, arabic)}
            </button>
          ))}
        </div>
      </div>
      {mode === 'services' ? (
        <>
          <label className="desk-search">
            <span>{t('Find a service', 'ابحث عن خدمة')}</span>
            <input
              type="search"
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              placeholder={t('Screen, battery, cooling…', 'شاشة، بطارية، تبريد…')}
            />
          </label>
          <div className="service-grid">
            {filtered.map(([icon, en, arabic, desc, descAr], i) => (
              <div className="service-tile" key={en} style={{ '--i': i }}>
                <span className="service-icon">
                  <Icon name={icon} />
                </span>
                <div>
                  <h3>{t(en, arabic)}</h3>
                  <p>{t(desc, descAr)}</p>
                  {user?.role !== 'technician' && (
                    <button type="button" onClick={() => book(t(en, arabic))}>
                      {t('Request service', 'اطلب الخدمة')}{' '}
                      <span aria-hidden="true">{ar ? '←' : '→'}</span>
                    </button>
                  )}
                </div>
              </div>
            ))}
          </div>
          {!filtered.length && (
            <p className="empty">
              {t('No services match this search.', 'ما في خدمات مطابقة للبحث.')}
            </p>
          )}
        </>
      ) : (
        <div className="tracking">
          <form onSubmit={track}>
            <label className="field">
              <span>{t('Repair order number', 'رقم طلب الصيانة')}</span>
              <input
                dir="ltr"
                value={number}
                onChange={(e) => setNumber(e.target.value)}
                placeholder="RO-…"
                required={!!user}
              />
            </label>
            <button disabled={loading}>
              {loading
                ? t('Searching…', 'جاري البحث…')
                : user
                  ? t('Show history', 'عرض سجل الطلب')
                  : t('Sign in to track', 'سجّل الدخول للتتبّع')}
            </button>
          </form>
          {message && <p role="alert">{message}</p>}
          {result && (
            <div className="track-result">
              <div className="track-title">
                <h3>{result.order.device?.model || t('Repair order', 'طلب صيانة')}</h3>
                <StatusBadge status={result.order.status} label={label} />
              </div>
              <p className="order-number" dir="ltr">
                {result.order.order_number}
              </p>
              <RepairSteps
                status={result.order.status}
                source={result.order.source}
                unrepairable={result.history.some((h) => h.to_status === 'Unrepairable')}
                label={label}
              />
              <ol className="timeline">
                {result.history.map((h, i) => (
                  <li key={h.id ?? i} style={{ '--i': i }}>
                    <HistoryEntry entry={h} user={user} label={label} ar={ar} />
                  </li>
                ))}
              </ol>
              {!result.history.length && (
                <p>{t('No status changes recorded.', 'ما في تغييرات مسجّلة بعد.')}</p>
              )}
            </div>
          )}
        </div>
      )}
    </div>
  );
}

export function HistoryEntry({ entry, user, label, ar }) {
  const id = entry.changed_by;
  const actor =
    entry.changed_by_name ||
    entry.actor?.name ||
    entry.changed_by?.name ||
    (id == null
      ? ar
        ? 'النظام'
        : 'System'
      : Number(id) === Number(user?.id)
        ? user.name
        : (ar ? 'المستخدم' : 'User') + ' #' + id);
  return (
    <>
      <strong>
        {entry.from_status && (
          <>
            {label(entry.from_status)} {ar ? '←' : '→'}{' '}
          </>
        )}
        {label(entry.to_status)}
      </strong>
      <span>{actor} · </span>
      <time dir="ltr">{entry.changed_at}</time>
    </>
  );
}
