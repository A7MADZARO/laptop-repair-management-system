import React, { useState, useEffect } from 'react';
import { PartEntry } from './PartEntry';
import { createRoot } from 'react-dom/client';
import { ServiceEntry } from './ServiceEntry';
import '@fontsource/ibm-plex-sans-arabic/latin-400.css';
import '@fontsource/ibm-plex-sans-arabic/latin-500.css';
import '@fontsource/ibm-plex-sans-arabic/latin-600.css';
import '@fontsource/ibm-plex-sans-arabic/latin-700.css';
import '@fontsource/ibm-plex-sans-arabic/arabic-400.css';
import '@fontsource/ibm-plex-sans-arabic/arabic-500.css';
import '@fontsource/ibm-plex-sans-arabic/arabic-600.css';
import '@fontsource/ibm-plex-sans-arabic/arabic-700.css';
import './style.css';
import { ServiceDesk, HistoryEntry } from './ServiceDesk';
import { InvoicePanel } from './InvoicePanel';
import { Icon } from './icons';
import { RepairScene } from './RepairScene';
import { OrderRow } from './OrderRow';
import { RepairSteps, StatusBadge } from './OrderStatus';
function NotificationLanguage({ token, user, tr, ar }) {
  const [saved, setSaved] = useState(user.preferred_language || '');
  const [value, setValue] = useState(saved || (ar ? 'ar' : 'en'));
  const [state, setState] = useState('idle');
  async function save(e) {
    e.preventDefault();
    setState('saving');
    try {
      const response = await fetch('/api/v1/auth/me', {
        method: 'PATCH',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'Accept-Language': ar ? 'ar' : 'en',
          Authorization: 'Bearer ' + token,
        },
        body: JSON.stringify({ preferred_language: value }),
      });
      if (!response.ok) throw Error();
      const payload = await response.json();
      if ((payload.data || payload.user)?.preferred_language !== value) throw Error();
      setSaved(value);
      setState('saved');
    } catch {
      setState('failed');
    }
  }
  return (
    <details className="menu">
      <summary>{tr('Repair email language', 'لغة رسائل الصيانة')}</summary>
      <form onSubmit={save}>
        <label className="field">
          <span>{tr('Email updates', 'إشعارات البريد')}</span>
          <select
            name="preferred_language"
            disabled={state === 'saving'}
            value={value}
            onChange={(e) => {
              setValue(e.target.value);
              setState('idle');
            }}
          >
            <option value="ar">العربية</option>
            <option value="en">English</option>
          </select>
        </label>
        <button disabled={state === 'saving' || saved === value}>
          {tr('Save preference', 'حفظ التفضيل')}
        </button>
      </form>
      {state === 'saved' && (
        <p role="status">{tr('Email language saved.', 'تم حفظ لغة الرسائل.')}</p>
      )}
      {state === 'failed' && (
        <p role="alert">
          {tr(
            'Could not save the email language. Try again later.',
            'تعذّر حفظ لغة الرسائل. حاول لاحقًا.'
          )}
        </p>
      )}
    </details>
  );
}
function Assignment({ order, token, tr, onAssign }) {
  const [people, setPeople] = useState(null),
    [failed, setFailed] = useState(false),
    [attempt, retry] = useState(0);
  const [saving, setSaving] = useState(false);
  useEffect(() => {
    const controller = new AbortController();
    setFailed(false);
    fetch('/api/v1/technicians', {
      headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
      signal: controller.signal,
    })
      .then(async (response) => {
        if (!response.ok) throw Error();
        setPeople((await response.json()).data);
      })
      .catch((err) => {
        if (err.name !== 'AbortError') setFailed(true);
      });
    return () => controller.abort();
  }, [token, attempt]);
  if (failed)
    return (
      <p role="alert">
        {tr('Could not load technicians.', 'تعذّر تحميل قائمة الفنيين.')}{' '}
        <button onClick={() => retry(attempt + 1)}>{tr('Retry', 'إعادة المحاولة')}</button>
      </p>
    );
  if (!people) return <p role="status">{tr('Loading technicians…', 'جاري تحميل الفنيين…')}</p>;
  if (!people.length)
    return (
      <p>
        {tr(
          'No active technicians. Ask a manager to activate a technician.',
          'ما في فنيين نشطين. اطلب من المدير تفعيل حساب فنّي.'
        )}
      </p>
    );
  return (
    <form
      onSubmit={async (e) => {
        e.preventDefault();
        const id = Number(new FormData(e.currentTarget).get('technician'));
        setSaving(true);
        try {
          await onAssign(id);
        } finally {
          setSaving(false);
        }
      }}
    >
      <label className="field">
        <span>{tr('Technician', 'الفنّي')}</span>
        <select name="technician" defaultValue={order.technician_id || ''} required>
          <option value="">{tr('Choose a technician', 'اختر الفنّي')}</option>
          {people.map((p) => (
            <option key={p.id} value={p.id}>
              {p.name} (#{p.id})
            </option>
          ))}
        </select>
      </label>
      <button disabled={saving}>{tr('Assign', 'تعيين')}</button>
    </form>
  );
}
function CustomerIntake({ api, load, tr, label, pick, busy }) {
  const [matches, show] = useState([]);
  const [checking, setChecking] = useState(false);
  const digits = (x) => String(x || '').replace(/[^0-9]/g, '');
  const canonical = (x) =>
    String(x || '')
      .trim()
      .toLowerCase();
  async function lookup(field, value) {
    if (!value) return [];
    const normalized = field === 'email' ? canonical : digits;
    const hits = [];
    let page = 1,
      last = 1;
    do {
      const result = await api('customers?' + new URLSearchParams({ search: value, page }));
      hits.push(...result.data.filter((c) => normalized(c[field]) === normalized(value)));
      last = Number(result.last_page || 1);
    } while (++page <= last);
    return hits;
  }
  async function save(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const values = Object.fromEntries(new FormData(form));
    values.phone = values.phone.trim();
    values.email = canonical(values.email) || null;
    setChecking(true);
    show([]);
    try {
      const byPhone = await lookup('phone', values.phone);
      const byEmail = await lookup('email', values.email);
      const existing = [...new Map([...byPhone, ...byEmail].map((c) => [c.id, c])).values()];
      if (existing.length) {
        show(existing);
        return;
      }
      const created = await api('customers', 'POST', values);
      form.reset();
      show([created.data]);
      await load();
    } catch {
      /* The request helper displays the error. */
    } finally {
      setChecking(false);
    }
  }
  return (
    <>
      <form className="card-form" onSubmit={save} onChange={() => show([])}>
        <h3>{tr('New customer', 'عميل جديد')}</h3>
        {['name', 'phone', 'email'].map((k) => (
          <label className="field" key={k}>
            <span>
              {k === 'email' ? tr('Email (optional)', 'البريد الإلكتروني (اختياري)') : label(k)}
            </span>
            <input
              name={k}
              type={k === 'phone' ? 'tel' : k === 'email' ? 'email' : 'text'}
              required={k !== 'email'}
              disabled={checking}
            />
          </label>
        ))}
        <button disabled={checking || busy}>{tr('Create customer', 'إنشاء عميل')}</button>
      </form>
      {matches.length > 0 && (
        <article className="panel" aria-live="polite">
          <strong>
            {tr(
              'Customer on file. Check the contact details before continuing.',
              'العميل مسجّل. راجع بيانات التواصل قبل المتابعة.'
            )}
          </strong>
          {matches.map((c) => (
            <p key={c.id}>
              {c.name} · <bdi>{c.phone}</bdi> · <bdi>{c.email}</bdi>{' '}
              <button type="button" onClick={() => pick(c.id)}>
                {tr('Use customer', 'اختيار العميل')} #{c.id}
              </button>
            </p>
          ))}
        </article>
      )}
    </>
  );
}
function App() {
  const [service, setService] = useState(''),
    [deskToggled, setDeskOpen] = useState(null);
  const [intakeId, setIntakeId] = useState('');
  const [token, T] = useState(sessionStorage.getItem('token') || ''),
    [user, U] = useState(null),
    [page, setPage] = useState('orders'),
    [data, D] = useState([]),
    [error, E] = useState(''),
    [busy, B] = useState(false),
    [ar, A] = useState(localStorage.getItem('language') === 'ar'),
    [selected, S] = useState(null),
    [register, R] = useState(false),
    [notice, N] = useState('');
  // Empty the list together with the page change, so a page never draws another page's records.
  function P(next) {
    if (next === page) return;
    D([]);
    B(true);
    setPage(next);
  }
  const [verificationEmail, setVerificationEmail] = useState('');
  const [recovering, setRecovering] = useState(false);
  async function resendVerification(e) {
    e.preventDefault();
    E('');
    N('');
    B(true);
    try {
      const response = await fetch('/api/v1/auth/resend-verification', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'Accept-Language': ar ? 'ar' : 'en',
        },
        body: JSON.stringify({ email: verificationEmail.trim() }),
      });
      if (response.status === 429)
        return E(
          tr('Please wait before requesting another link.', 'انتظر قليلًا قبل طلب رابط آخر.')
        );
      if (!response.ok || !response.headers.get('content-type')?.includes('application/json'))
        throw Error();
      N(
        tr(
          'If this account needs verification, check your inbox for a new link.',
          'إذا كان الحساب بحاجة للتأكيد، راجع بريدك للحصول على رابط جديد.'
        )
      );
      setRecovering(false);
    } catch {
      E(
        tr(
          'Could not request a new link. Try again later or contact the shop.',
          'تعذّر طلب رابط جديد. حاول لاحقًا أو تواصل مع المحل.'
        )
      );
    } finally {
      B(false);
    }
  }
  function openRecovery(email) {
    setVerificationEmail(email || '');
    R(false);
    E('');
    N('');
    setRecovering(true);
  }
  useEffect(() => {
    document.documentElement.lang = ar ? 'ar' : 'en';
    document.documentElement.dir = ar ? 'rtl' : 'ltr';
    localStorage.setItem('language', ar ? 'ar' : 'en');
  }, [ar]);
  // Success messages leave by themselves. Errors stay until the next request or a click.
  useEffect(() => {
    if (!notice) return;
    const timer = setTimeout(() => N(''), 6000);
    return () => clearTimeout(timer);
  }, [notice]);
  const detail = React.useRef(null);
  useEffect(() => {
    const top = detail.current?.getBoundingClientRect().top;
    if (top < 0 || top > innerHeight * 0.4) detail.current.scrollIntoView();
  }, [selected?.id]);
  const tr = (en, arabic) => (ar ? arabic : en);
  const labels = {
    orders: 'طلبات الصيانة',
    services: 'الخدمات',
    parts: 'قطع الغيار',
    customers: 'العملاء',
    settings: 'الإعدادات',
    employees: 'الموظفون',
    'reports/stock': 'تقرير المخزون',
    'reports/revenue': 'تقرير الإيرادات',
    'reports/orders': 'تقرير الطلبات',
    name: 'الاسم',
    email: 'البريد الإلكتروني',
    phone: 'الهاتف',
    password: 'كلمة المرور',
    password_confirmation: 'تأكيد كلمة المرور',
    brand: 'الشركة',
    model: 'الموديل',
    serial_number: 'الرقم التسلسلي',
    fault_description: 'وصف العطل',
    status: 'الحالة',
    staff: 'موظف',
    technician: 'فني',
    manager: 'مدير',
    customer: 'عميل',
    under_diagnosis: 'قيد التشخيص',
    waiting_for_part: 'بانتظار قطعة',
    under_repair: 'قيد الصيانة',
    ready: 'جاهز',
    unrepairable: 'غير قابل للإصلاح',
    delivered: 'تم التسليم',
    Booked: 'محجوز',
    Received: 'تم الاستلام',
    'Under Diagnosis': 'قيد التشخيص',
    'Waiting for Part': 'بانتظار قطعة',
    'Under Repair': 'قيد الصيانة',
    Ready: 'جاهز',
    Unrepairable: 'غير قابل للإصلاح',
    Delivered: 'تم التسليم',
    Cancelled: 'ملغى',
    quantity: 'الكمية',
    unit_price: 'سعر الوحدة',
    order_number: 'رقم الطلب',
    created_at: 'تاريخ الإنشاء',
    is_active: 'نشط',
    price: 'السعر',
    id: 'المعرف',
    paid: 'مدفوع',
    unpaid: 'غير مدفوع',
  };
  Object.assign(labels, {
    customer_id: 'رقم العميل',
    technician_id: 'رقم الفني',
    device_id: 'رقم الجهاز',
    invoice_number: 'رقم الفاتورة',
    total_amount: 'المبلغ الإجمالي',
    approx_price: 'السعر التقريبي',
    source: 'المصدر',
    online: 'إلكتروني',
    walk_in: 'حضوري',
    role: 'الدور',
    type: 'النوع',
    repair: 'صيانة',
    inspection: 'فحص',
    key: 'الإعداد',
    value: 'القيمة',
    inspection_fee: 'رسوم الفحص',
    booking_expiry_days: 'مدة انتهاء الحجز',
    true: 'نعم',
    false: 'لا',
    updated_at: 'آخر تحديث',
    received_at: 'تاريخ الاستلام',
    cancel_reason: 'سبب الإلغاء',
    created_by: 'أنشأه',
    price_note: 'ملاحظة السعر',
  });
  Object.assign(labels, {
    stock_value: 'قيمة المخزون',
    average_repair_time: 'متوسط زمن الإصلاح',
    total: 'المجموع',
    revenue: 'الإيرادات',
    paid_invoices: 'الفواتير المدفوعة',
  });
  const labelsEn = {
    customer: 'Customer',
    staff: 'Staff',
    technician: 'Technician',
    manager: 'Manager',
    orders: 'Orders',
    services: 'Services',
    parts: 'Parts',
    customers: 'Customers',
    employees: 'Employees',
    settings: 'Settings',
    'reports/stock': 'Stock report',
    'reports/revenue': 'Revenue report',
    'reports/orders': 'Orders report',
    name: 'Name',
    email: 'Email',
    phone: 'Phone',
    password: 'Password',
    password_confirmation: 'Confirm password',
    customer_id: 'Customer ID',
    brand: 'Brand',
    model: 'Model',
    serial_number: 'Serial number',
    fault_description: 'What is wrong?',
    note: 'Note',
    reason: 'Reason',
    status: 'Status',
    type: 'Type',
    source: 'Source',
    online: 'Online',
    walk_in: 'Walk-in',
    role: 'Role',
    value: 'Value',
    quantity: 'Quantity',
    unit_price: 'Unit price',
    approx_price: 'Approx. price',
    price: 'Price',
    price_note: 'Price note',
    created_at: 'Created',
    inspection_fee: 'Inspection fee',
    booking_expiry_days: 'Booking expiry (days)',
    total: 'Total',
    revenue: 'Revenue',
    paid_invoices: 'Paid invoices',
    average_repair_time: 'Average repair time (hours)',
    stock_value: 'Stock value',
    id: 'ID',
  };
  Object.assign(labels, { note: 'ملاحظة', reason: 'السبب', customer_id: 'رقم العميل' });
  const label = (x) => (ar ? labels : labelsEn)[x] || x;
  useEffect(() => {
    if (!user || page !== 'orders') setIntakeId('');
  }, [user, page]);
  async function api(path, method = 'GET', body) {
    B(true);
    E('');
    try {
      const res = await fetch('/api/v1/' + path, {
        method,
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          Authorization: 'Bearer ' + token,
          'Accept-Language': ar ? 'ar' : 'en',
        },
        ...(body ? { body: JSON.stringify(body) } : {}),
      });
      const j = res.status === 204 ? {} : await res.json();
      if (!res.ok) {
        const duplicate =
          path === 'auth/register' &&
          (res.status === 409 ||
            (res.status === 422 &&
              /taken|already|registered|unique|مستخدم|مسجل/i.test(
                String(j.errors?.email || j.message)
              )));
        throw Error(
          duplicate
            ? tr(
                'This email is already registered. Sign in or request a new link.',
                'البريد مسجّل مسبقًا. سجّل الدخول أو اطلب رابطًا جديدًا.'
              )
            : j.message || 'Request failed'
        );
      }
      return j;
    } catch (e) {
      // A refused action replaces the last success message. A failed reload does not.
      if (method !== 'GET') N('');
      E(e.message);
      throw e;
    } finally {
      B(false);
    }
  }
  useEffect(() => {
    if (token)
      api('auth/me')
        .then((j) => U(j.data))
        .catch(() => {
          T('');
          sessionStorage.removeItem('token');
        });
  }, [token]);
  const datedReport = page === 'reports/orders' || page === 'reports/revenue';
  const [report, setReport] = useState(null);
  const appliedReport = report?.query ?? '';
  const summary = report?.summary;
  function applyDates(form) {
    const values = form ? new FormData(form) : null;
    const params = new URLSearchParams();
    for (const key of ['from', 'to']) {
      if (values?.get(key)) params.set(key, values.get(key));
    }
    if (params.get('from') && params.get('to') && params.get('to') < params.get('from')) {
      E(
        tr(
          'Choose an end date on or after the start date.',
          'تاريخ النهاية يجب ألا يسبق تاريخ البداية.'
        )
      );
      return;
    }
    load(params.toString());
  }
  async function download(path, name) {
    try {
      const res = await fetch('/api/v1/' + path, {
        headers: { Authorization: 'Bearer ' + token, 'Accept-Language': ar ? 'ar' : 'en' },
      });
      if (!res.ok) throw Error(tr('Download failed', 'فشل التنزيل'));
      const url = URL.createObjectURL(await res.blob());
      const a = document.createElement('a');
      a.href = url;
      a.download = name;
      a.click();
      setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (e) {
      E(e.message);
    }
  }
  const [queueQuery, setQueueQuery] = useState('');
  const listRequest = React.useRef(0);
  async function load(query = page === 'orders' ? queueQuery : '') {
    if (typeof query !== 'string') query = queueQuery;
    const request = ++listRequest.current;
    try {
      const canFilter = datedReport || (page === 'orders' && (staff || tech));
      const path = canFilter && query ? page + '?' + query : page;
      const j = await api(path);
      if (request !== listRequest.current) return;
      D(Array.isArray(j.data) ? j.data : j.data?.data || []);
      if (datedReport) setReport({ query, summary: j.summary });
    } catch {
      // Keep the last successful report, its rows and its PDF range together.
      if (request === listRequest.current && !datedReport) D([]);
    }
  }
  useEffect(() => {
    setReport(null);
    D([]);
    if (user) {
      S(null);
      if (page !== 'orders') setQueueQuery('');
      load();
    }
    return () => {
      listRequest.current++;
    };
  }, [user, page]);
  function filterQueue(form) {
    const params = new URLSearchParams();
    if (form) {
      const fields = new FormData(form);
      const text = String(fields.get('search') || '').trim();
      if (text) params.set('search', text);
      if (fields.has('unassigned')) params.set('unassigned', '1');
    }
    const query = params.toString();
    setQueueQuery(query);
    S(null);
    D([]);
    load(query);
  }
  useEffect(() => {
    if (!user) setQueueQuery('');
  }, [user]);
  async function submit(e, path, method, transform) {
    e.preventDefault();
    const v = Object.fromEntries(new FormData(e.target));
    try {
      await api(path, method, transform ? transform(v) : v);
      N(tr('Saved successfully', 'تم الحفظ'));
      e.target.reset();
      await load();
      await refreshOrder();
    } catch {}
  }
  async function refreshOrder() {
    if (selected) {
      const j = await api('orders/' + selected.id);
      S(j.data);
    }
  }
  const [checkingDevice, checkDevice] = useState(false);
  async function intake(e) {
    e.preventDefault();
    const form = e.currentTarget;
    const v = Object.fromEntries(new FormData(form));
    const serial = v.serial_number.trim();
    const device = { brand: v.brand, model: v.model, serial_number: serial };
    const payload = { fault_description: v.fault_description, device };
    if (!staff) return submit(e, 'orders', 'POST', () => payload);
    checkDevice(true);
    N('');
    try {
      payload.customer_id = Number(v.customer_id);
      const { data: devices } = await api('devices?customer_id=' + payload.customer_id);
      const sameSerial = (d) => d?.serial_number?.trim().toLowerCase() === serial.toLowerCase();
      const existing = devices.find(sameSerial);
      if (existing) {
        let page = 1;
        while (true) {
          const result = await api(
            'orders?' + new URLSearchParams({ search: serial, page, per_page: 100 })
          );
          const open = result.data.find(
            (o) =>
              Number(o.device_id) === Number(existing.id) &&
              !['Cancelled', 'Delivered'].includes(o.status)
          );
          if (open) {
            E(
              tr('This device already has an open order', 'يوجد طلب مفتوح لهذا الجهاز') +
                ' · ' +
                open.order_number
            );
            return;
          }
          if (page >= Number(result.meta?.last_page || 1)) break;
          page++;
        }
        delete payload.device;
        payload.device_id = existing.id;
      }
      const response = await api('orders', 'POST', payload);
      form.reset();
      await load();
      N(tr('Order received', 'تم استلام الطلب') + ' · ' + response.data.order_number);
    } catch (err) {
      if (/serial|duplicate|already has an open|SQLSTATE/i.test(err.message))
        E(
          tr(
            'Check the serial number, device owner and open repairs before retrying.',
            'راجع الرقم التسلسلي ومالك الجهاز والطلبات المفتوحة قبل المحاولة.'
          )
        );
    } finally {
      checkDevice(false);
    }
  }
  const staff = ['staff', 'manager'].includes(user?.role),
    manager = user?.role === 'manager',
    tech = user?.role === 'technician';
  const [noteAuthors, setNoteAuthors] = useState({});
  const needsAuthors =
    staff && selected?.notes?.some((note) => !note.technician_name && !note.technician?.name);
  useEffect(() => {
    setNoteAuthors({});
    if (!needsAuthors) return;
    const controller = new AbortController();
    fetch('/api/v1/technicians', {
      headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
      signal: controller.signal,
    })
      .then(async (response) => {
        if (!response.ok) return;
        const { data } = await response.json();
        if (!controller.signal.aborted) {
          setNoteAuthors(Object.fromEntries(data.map((person) => [person.id, person.name])));
        }
      })
      .catch(() => {
        /* Keep the recorded identifier if the directory is unavailable. */
      });
    return () => controller.abort();
  }, [token, needsAuthors]);
  function focusForm(selector) {
    requestAnimationFrame(() => {
      const el = document.querySelector(selector);
      el?.scrollIntoView({ block: 'center' });
      el?.focus();
    });
  }
  function chooseService(name) {
    setService(name);
    P('orders');
    if (!user) {
      R(false);
      focusForm('.sign-in input');
    } else focusForm('[name="fault_description"]');
  }
  const desk = (
    <ServiceDesk
      ar={ar}
      user={user}
      token={token}
      label={label}
      book={chooseService}
      login={() => {
        R(false);
        focusForm('.sign-in input');
      }}
    />
  );
  const [catalogSearch, setCatalogSearch] = useState('');
  useEffect(() => {
    setCatalogSearch('');
  }, [page, user?.id]);
  const catalogRows =
    page !== 'services'
      ? data
      : data.filter((row) => {
          const active = row.is_active === true || Number(row.is_active) === 1;
          return (
            typeof row.name === 'string' &&
            (manager || active) &&
            row.name.toLowerCase().includes(catalogSearch.trim().toLowerCase())
          );
        });
  const editableCharges =
    selected &&
    !selected.invoice &&
    Number(selected.technician_id) === Number(user?.id) &&
    ['Under Diagnosis', 'Waiting for Part', 'Under Repair'].includes(selected.status);
  const allowed = selected?.allowed_transitions || [];
  const nextStatuses = allowed.filter((status) => status !== 'Received' && status !== 'Cancelled');
  const deskOpen = deskToggled ?? user?.role === 'customer';
  const examples = {
    brand: 'Dell',
    model: 'Latitude 7420',
    serial_number: tr('On the sticker under the laptop', 'على الملصق أسفل الجهاز'),
    fault_description: tr('The screen flickers after ten minutes', 'الشاشة بترمش بعد عشر دقايق'),
  };
  // Which columns each list shows. Report rows show every column the API returns.
  const rowFields = {
    customers: ['phone', 'email', 'created_at'],
    employees: ['email'],
    settings: ['value'],
    [page.startsWith('reports/') ? page : '']: Object.keys(data[0] || {}),
  };
  const reportBar = {
    'reports/stock': 'stock_value',
    'reports/revenue': 'revenue',
    'reports/orders': 'total',
  };
  const largest = Math.max(1, ...data.map((x) => Number(x[reportBar[page]]) || 0));
  const barWidth = (x) => (100 * Number(x[reportBar[page]])) / largest + '%';
  // A manager edits these in place, so the same values are not listed twice.
  const editable = manager && ['parts', 'services', 'settings'].includes(page);
  const columns = editable ? [] : rowFields[page] || ['approx_price', 'quantity', 'unit_price'];
  const pages = [
    'orders',
    'services',
    ...(staff || tech ? ['parts'] : []),
    ...(staff ? ['customers', 'settings'] : []),
    ...(manager ? ['employees', 'reports/stock', 'reports/revenue', 'reports/orders'] : []),
  ];
  const languageButton = (
    <button type="button" className="language" onClick={() => A(!ar)}>
      {ar ? 'English' : 'العربية'}
    </button>
  );
  const brand = (
    <header>
      <span className="brand-icon">
        <Icon name="pulse" />
      </span>
      <h1>{tr('Laptop Repair Shop', 'محل صيانة اللابتوب')}</h1>
      {!user && languageButton}
    </header>
  );
  const messages = (
    <div className="messages">
      {busy && (
        <p role="status" className="loading-bar">
          {tr('Loading…', 'جاري التحميل…')}
        </p>
      )}
      {error && (
        <div className="toast">
          <p role="alert">{error}</p>
          <button type="button" aria-label={tr('Dismiss', 'إخفاء')} onClick={() => E('')}>
            <Icon name="close" />
          </button>
        </div>
      )}
      {notice && (
        <div className="toast">
          <Icon name="check" />
          <p role="status">{notice}</p>
        </div>
      )}
    </div>
  );
  return (
    <main className={user ? 'workspace' : 'entry'} dir={ar ? 'rtl' : 'ltr'}>
      {messages}
      {!user && brand}
      {!user ? (
        <>
          <div className="hero">
            <div className="hero-text">
              <h2>
                {tr(
                  'Laptop repair you can follow step by step',
                  'صيانة لابتوبك، وتتابعها خطوة بخطوة'
                )}
              </h2>
              <p>
                {tr(
                  'Book online, see where your laptop is at every stage, and download the invoice when it is ready.',
                  'احجز من مكانك، وشوف وين وصل جهازك بكل مرحلة، ونزّل الفاتورة لما يجهز.'
                )}
              </p>
            </div>
            <RepairScene tr={tr} />
            <div className="sign-in">
              {recovering ? (
                <form onSubmit={resendVerification}>
                  <h2>{tr('Verify your email', 'تأكيد البريد الإلكتروني')}</h2>
                  <p>
                    {tr(
                      'Expired or missing link? Enter the email you registered with.',
                      'انتهت صلاحية الرابط أو لم يصلك؟ أدخل البريد الذي سجّلت به.'
                    )}
                  </p>
                  <label className="field">
                    <span>{label('email')}</span>
                    <input
                      required
                      type="email"
                      autoComplete="email"
                      value={verificationEmail}
                      onChange={(e) => setVerificationEmail(e.target.value)}
                    />
                  </label>
                  <button disabled={busy}>{tr('Send new link', 'إرسال رابط جديد')}</button>
                  <button
                    type="button"
                    onClick={() => {
                      setRecovering(false);
                      E('');
                    }}
                  >
                    {tr('Back to sign in', 'العودة لتسجيل الدخول')}
                  </button>
                </form>
              ) : register ? (
                <form
                  onSubmit={async (e) => {
                    e.preventDefault();
                    try {
                      setVerificationEmail(e.currentTarget.elements.email.value);
                      await api(
                        'auth/register',
                        'POST',
                        Object.fromEntries(new FormData(e.target))
                      );
                      N(
                        tr(
                          'Registration successful. Check your email.',
                          'تم التسجيل. تحقق من بريدك الإلكتروني.'
                        )
                      );
                      R(false);
                    } catch {}
                  }}
                >
                  <h2>{tr('Register', 'إنشاء حساب')}</h2>
                  {['name', 'email', 'phone', 'password', 'password_confirmation'].map((k) => (
                    <label className="field" key={k}>
                      <span>{label(k)}</span>
                      <input
                        name={k}
                        placeholder={label(k)}
                        type={
                          k.includes('password') ? 'password' : k === 'email' ? 'email' : 'text'
                        }
                        required
                      />
                    </label>
                  ))}
                  <button>{tr('Register', 'إنشاء حساب')}</button>
                  <button type="button" onClick={() => R(false)}>
                    {tr('Back', 'رجوع')}
                  </button>
                  <button
                    type="button"
                    className="link"
                    onClick={(e) => openRecovery(e.currentTarget.form.elements.email.value)}
                  >
                    {tr('Resend verification link', 'إعادة إرسال رابط التحقق')}
                  </button>
                </form>
              ) : (
                <form
                  onSubmit={async (e) => {
                    e.preventDefault();
                    try {
                      const j = await api(
                        'auth/login',
                        'POST',
                        Object.fromEntries(new FormData(e.target))
                      );
                      sessionStorage.setItem('token', j.token);
                      T(j.token);
                      U(j.user);
                    } catch {}
                  }}
                >
                  <h2>{tr('Sign in', 'تسجيل الدخول')}</h2>
                  <label className="field">
                    <span>{label('email')}</span>
                    <input
                      name="email"
                      type="email"
                      autoComplete="email"
                      placeholder={tr('Email', 'البريد الإلكتروني')}
                      required
                    />
                  </label>
                  <label className="field">
                    <span>{label('password')}</span>
                    <input
                      name="password"
                      type="password"
                      autoComplete="current-password"
                      placeholder={tr('Password', 'كلمة المرور')}
                      required
                    />
                  </label>
                  <button disabled={busy}>{tr('Login', 'دخول')}</button>
                  <button type="button" onClick={() => R(true)}>
                    {tr('Register', 'إنشاء حساب')}
                  </button>
                  <button
                    type="button"
                    className="link"
                    onClick={(e) =>
                      openRecovery(e.currentTarget.form.elements.email.value || verificationEmail)
                    }
                  >
                    {tr('Resend verification link', 'إعادة إرسال رابط التحقق')}
                  </button>
                </form>
              )}
            </div>
          </div>
          {desk}
        </>
      ) : (
        <>
          <aside className="rail">
            {brand}
            <nav>
              {pages.map((x) => {
                const [group, name] = x.includes('/') ? x.split('/') : ['', x];
                return (
                  <React.Fragment key={x}>
                    {x === 'reports/stock' && <h2>{tr('Reports', 'التقارير')}</h2>}
                    <button aria-current={page === x ? 'page' : undefined} onClick={() => P(x)}>
                      <Icon name={x} />
                      {ar ? (
                        <span>{label(x).replace('تقرير ', '')}</span>
                      ) : (
                        <span>
                          {/* Screen readers hear "reports/orders", the heading above shows the group. */}
                          {group && <span className="nav-group">{group}/</span>}
                          <span className="nav-name">{name}</span>
                        </span>
                      )}
                    </button>
                  </React.Fragment>
                );
              })}
              <button
                className="logout"
                onClick={async () => {
                  try {
                    await api('auth/logout', 'POST');
                  } finally {
                    sessionStorage.removeItem('token');
                    T('');
                    U(null);
                    D([]);
                    setPage('orders');
                  }
                }}
              >
                <Icon name="logout" />
                <span>{tr('Logout', 'خروج')}</span>
              </button>
            </nav>
          </aside>
          <div className="content">
            <div className="topbar">
              <h2>{label(page)}</h2>
              <button
                type="button"
                className="desk-toggle"
                aria-expanded={deskOpen}
                onClick={() => setDeskOpen(!deskOpen)}
              >
                {tr('Repair centre', 'مركز الصيانة')} <Icon name="chevron" />
              </button>
              {user.role === 'customer' && (
                <NotificationLanguage key={user.id} {...{ token, user, tr, ar }} />
              )}
              {languageButton}
              <p className="user">
                <span className="avatar" aria-hidden="true">
                  {user.name[0]}
                </span>
                <span>
                  <strong>{user.name}</strong>
                  <br />
                  {label(user.role)}
                </span>
              </p>
            </div>
            {deskOpen && desk}
            {manager && page.startsWith('reports/') && (
              <div className="report-tools" key={page}>
                {datedReport ? (
                  <>
                    <form
                      className="toolbar"
                      onSubmit={(e) => {
                        e.preventDefault();
                        applyDates(e.currentTarget);
                      }}
                      onReset={() => applyDates(null)}
                    >
                      <label className="field">
                        <span>{tr('From', 'من تاريخ')}</span>
                        <input type="date" name="from" />
                      </label>
                      <label className="field">
                        <span>{tr('To', 'إلى تاريخ')}</span>
                        <input type="date" name="to" />
                      </label>
                      <button disabled={busy}>{tr('Apply dates', 'تطبيق الفترة')}</button>
                      <button type="reset" disabled={busy}>
                        {tr('All dates', 'كل التواريخ')}
                      </button>
                    </form>
                    <p role="status">
                      {tr('Showing', 'الفترة المعروضة')} ·{' '}
                      {appliedReport ? (
                        <bdi>
                          {new URLSearchParams(appliedReport).get('from') || '…'} —{' '}
                          {new URLSearchParams(appliedReport).get('to') || '…'}
                        </bdi>
                      ) : (
                        tr('All dates', 'كل التواريخ')
                      )}
                    </p>
                    {summary && (
                      <dl
                        className="report-summary"
                        aria-label={tr('Report summary', 'ملخص التقرير')}
                      >
                        {page === 'reports/orders' ? (
                          <>
                            <div>
                              <dt>{tr('Total orders', 'إجمالي الطلبات')}</dt>
                              <dd>{summary.total}</dd>
                            </div>
                            <div>
                              <dt>
                                {tr('Average repair time (hours)', 'متوسط زمن الإصلاح بالساعات')}
                              </dt>
                              <dd>{summary.average_repair_time?.toFixed(2) ?? '—'}</dd>
                            </div>
                          </>
                        ) : (
                          <>
                            <div>
                              <dt>{tr('Paid invoices', 'الفواتير المدفوعة')}</dt>
                              <dd>{summary.paid_invoices}</dd>
                            </div>
                            <div>
                              <dt>{tr('Total revenue', 'إجمالي الإيرادات')}</dt>
                              <dd>{summary.revenue}</dd>
                            </div>
                          </>
                        )}
                      </dl>
                    )}
                  </>
                ) : (
                  <p>{tr('Stock is a current snapshot.', 'المخزون يعرض الكميات الحالية.')}</p>
                )}
                <button
                  disabled={busy}
                  onClick={() => {
                    const params = new URLSearchParams(
                      page === 'reports/stock' ? '' : appliedReport
                    );
                    params.set('format', 'pdf');
                    download(page + '?' + params.toString(), page.split('/')[1] + '.pdf');
                  }}
                >
                  {tr('Download PDF', 'تنزيل PDF')}
                </button>
              </div>
            )}
            {page === 'orders' && !tech && (
              <form className="card-form" onSubmit={intake}>
                <h3>
                  {staff
                    ? tr('New walk-in repair', 'طلب صيانة جديد من المحل')
                    : tr('Book a repair', 'احجز صيانة')}
                </h3>
                {staff && (
                  <label className="field">
                    <span>{label('customer_id')}</span>
                    <input
                      defaultValue={intakeId}
                      name="customer_id"
                      type="number"
                      min="1"
                      placeholder={tr('Customer ID', 'رقم العميل')}
                      required
                    />
                  </label>
                )}
                {['brand', 'model', 'serial_number', 'fault_description'].map((x) => (
                  <label className={'field ' + x} key={x === 'fault_description' ? x + service : x}>
                    <span>{label(x)}</span>
                    <input
                      name={x}
                      defaultValue={x === 'fault_description' ? service : undefined}
                      placeholder={examples[x]}
                      required
                    />
                  </label>
                ))}
                <button disabled={busy || checkingDevice}>{tr('Create order', 'إنشاء طلب')}</button>
              </form>
            )}
            {page === 'orders' && (staff || tech) && (
              <form
                role="search"
                className="toolbar"
                onSubmit={(e) => {
                  e.preventDefault();
                  filterQueue(e.currentTarget);
                }}
                onReset={() => filterQueue(null)}
              >
                <label className="field">
                  <span>
                    {tr(
                      'Order number, serial or customer phone',
                      'رقم الطلب أو الرقم التسلسلي أو هاتف العميل'
                    )}
                  </span>
                  <input
                    name="search"
                    type="search"
                    dir="auto"
                    defaultValue={new URLSearchParams(queueQuery).get('search') || ''}
                  />
                </label>
                <label className="check">
                  <input
                    type="checkbox"
                    name="unassigned"
                    defaultChecked={new URLSearchParams(queueQuery).has('unassigned')}
                  />{' '}
                  {tr('Unassigned only', 'الطلبات غير المعيّنة فقط')}
                </label>
                <button disabled={busy}>{tr('Search orders', 'بحث في الطلبات')}</button>
                <button type="reset" className="quiet">
                  {tr('Clear filters', 'مسح الفلاتر')}
                </button>
              </form>
            )}
            {page === 'parts' && manager && (
              <form
                className="card-form"
                onSubmit={(e) =>
                  submit(e, 'parts', 'POST', (v) => ({
                    ...v,
                    quantity: Number(v.quantity),
                    unit_price: Number(v.unit_price),
                  }))
                }
              >
                <h3>{tr('New part', 'قطعة جديدة')}</h3>
                <label className="field">
                  <span>{label('name')}</span>
                  <input name="name" required placeholder={tr('Name', 'الاسم')} />
                </label>
                <label className="field">
                  <span>{label('quantity')}</span>
                  <input name="quantity" type="number" min="0" required />
                </label>
                <label className="field">
                  <span>{label('unit_price')}</span>
                  <input name="unit_price" type="number" min="0" step=".01" required />
                </label>
                <button>{tr('Add part', 'إضافة قطعة')}</button>
              </form>
            )}
            {page === 'customers' && staff && (
              <CustomerIntake
                {...{ api, load, tr, label, busy }}
                pick={(id) => {
                  setIntakeId(id);
                  P('orders');
                  focusForm('[name="brand"]');
                }}
              />
            )}
            {page === 'employees' && manager && (
              <form className="card-form" onSubmit={(e) => submit(e, 'employees', 'POST')}>
                <h3>{tr('New employee', 'موظف جديد')}</h3>
                <label className="field">
                  <span>{label('name')}</span>
                  <input name="name" placeholder={tr('Name', 'الاسم')} required />
                </label>
                <label className="field">
                  <span>{label('email')}</span>
                  <input
                    name="email"
                    type="email"
                    required
                    placeholder={tr('Email', 'البريد الإلكتروني')}
                  />
                </label>
                <label className="field">
                  <span>{label('phone')}</span>
                  <input name="phone" required placeholder={tr('Phone', 'الهاتف')} />
                </label>
                <label className="field">
                  <span>{label('role')}</span>
                  <select name="role">
                    <option value="staff">{label('staff')}</option>
                    <option value="technician">{label('technician')}</option>
                  </select>
                </label>
                <button>{tr('Create employee', 'إنشاء موظف')}</button>
              </form>
            )}
            {page === 'services' && (
              <div className="toolbar">
                <label className="field">
                  <span>{tr('Search the service catalog', 'البحث في كتالوج الخدمات')}</span>
                  <input
                    type="search"
                    name="catalog_search"
                    value={catalogSearch}
                    onChange={(e) => setCatalogSearch(e.target.value)}
                  />
                </label>
                {manager ? (
                  <button type="button" onClick={() => P('settings')}>
                    {tr('Manage inspection fee', 'تعديل رسوم الفحص')}
                  </button>
                ) : (
                  <p>{tr('Only active services are listed.', 'تظهر الخدمات النشطة فقط.')}</p>
                )}
                {!busy && !error && data.length > 0 && !catalogRows.length && (
                  <p role="status">{tr('No matching services.', 'لا توجد خدمات مطابقة.')}</p>
                )}
              </div>
            )}
            {page === 'services' && manager && (
              <form
                className="card-form"
                onSubmit={(e) =>
                  submit(e, 'services', 'POST', (v) => ({
                    ...v,
                    approx_price: Number(v.approx_price),
                  }))
                }
              >
                <h3>{tr('New service', 'خدمة جديدة')}</h3>
                <label className="field">
                  <span>{label('name')}</span>
                  <input name="name" required placeholder={tr('Service name', 'اسم الخدمة')} />
                </label>
                <label className="field">
                  <span>{label('approx_price')}</span>
                  <input
                    name="approx_price"
                    type="number"
                    min="0"
                    step=".01"
                    required
                    placeholder={tr('Price', 'السعر')}
                  />
                </label>
                <button>{tr('Add service', 'إضافة خدمة')}</button>
              </form>
            )}
            {!busy &&
              !error &&
              data.length === 0 &&
              (page === 'orders' && user.role === 'customer' ? (
                <div className="empty">
                  <p>{tr('You have no repairs yet.', 'لا توجد طلبات صيانة لديك بعد.')}</p>
                  <button type="button" onClick={() => focusForm('input[name="brand"]')}>
                    {tr('Book a repair', 'احجز صيانة')}
                  </button>
                </div>
              ) : (
                <p className="empty">{tr('No records to display', 'لا توجد سجلات لعرضها')}</p>
              ))}
            {busy && !data.length && (
              <div className="skeleton" aria-hidden="true">
                <i />
                <i />
                <i />
              </div>
            )}
            <div
              className={'records' + (selected && page === 'orders' ? ' split' : '')}
              key={'list-' + page}
            >
              <section className={'list ' + page.replace('/', '-')}>
                {catalogRows.map((x, i) =>
                  page === 'orders' ? (
                    <OrderRow
                      key={x.id}
                      order={x}
                      index={i}
                      open={selected?.id === x.id}
                      {...{ tr, label, showTechnician: staff || tech }}
                      manage={() =>
                        api('orders/' + x.id)
                          .then((j) => S(j.data))
                          .catch(() => {})
                      }
                    />
                  ) : (
                    <article key={x.id || x.key || i} style={{ '--i': i }}>
                      <div className="row-title">
                        <strong>{x.name || label(x.key || x.type || x.status)}</strong>
                        {x.id && !page.startsWith('reports/') && <small>#{x.id}</small>}
                        {x.role && page === 'employees' && (
                          <span className="badge">{label(x.role)}</span>
                        )}
                        {'is_active' in x && !x.is_active && (
                          <span className="badge tone-cancelled">{tr('Inactive', 'غير نشط')}</span>
                        )}
                        {page === 'reports/stock' && Number(x.quantity) === 0 && (
                          <span className="badge tone-unrepairable">
                            {tr('Out of stock', 'نفد المخزون')}
                          </span>
                        )}
                      </div>
                      <dl className="facts">
                        {columns
                          .filter((k) => !page.startsWith('reports/') || x[k] !== null)
                          .map((k) => (
                            <div key={k} data-key={k}>
                              <dt>{label(k)}</dt>
                              <dd>
                                <bdi>{String(x[k] ?? '—')}</bdi>
                              </dd>
                            </div>
                          ))}
                      </dl>
                      {x.deactivation_warning && <p className="hint">{x.deactivation_warning}</p>}
                      {reportBar[page] && (
                        <span className="meter" aria-hidden="true">
                          <i style={{ width: barWidth(x) }} />
                        </span>
                      )}
                      {manager && page === 'parts' && (
                        <>
                          <form
                            onSubmit={(e) =>
                              submit(e, 'parts/' + x.id, 'PUT', (v) => ({
                                ...v,
                                quantity: Number(v.quantity),
                                unit_price: Number(v.unit_price),
                              }))
                            }
                          >
                            <label className="field">
                              <span>{label('name')}</span>
                              <input name="name" defaultValue={x.name} required />
                            </label>
                            <label className="field">
                              <span>{label('quantity')}</span>
                              <input
                                name="quantity"
                                type="number"
                                min="0"
                                defaultValue={x.quantity}
                                required
                              />
                            </label>
                            <label className="field">
                              <span>{label('unit_price')}</span>
                              <input
                                name="unit_price"
                                type="number"
                                min="0"
                                step=".01"
                                defaultValue={x.unit_price}
                                required
                              />
                            </label>
                            <button>{tr('Save part', 'حفظ القطعة')}</button>
                          </form>
                          <button
                            className="quiet"
                            onClick={() =>
                              api('parts/' + x.id + '/status', 'PATCH', { is_active: !x.is_active })
                                .then(load)
                                .catch(() => {})
                            }
                          >
                            {x.is_active ? tr('Deactivate', 'تعطيل') : tr('Activate', 'تفعيل')}
                          </button>
                        </>
                      )}
                      {manager && page === 'services' && (
                        <form
                          onSubmit={(e) =>
                            submit(e, 'services/' + x.id, 'PUT', (v) => ({
                              ...v,
                              approx_price: Number(v.approx_price),
                              is_active: v.is_active === 'true',
                            }))
                          }
                        >
                          <label className="field">
                            <span>{label('name')}</span>
                            <input name="name" defaultValue={x.name} required />
                          </label>
                          <label className="field">
                            <span>{label('approx_price')}</span>
                            <input
                              name="approx_price"
                              type="number"
                              min="0"
                              step=".01"
                              defaultValue={x.approx_price}
                              required
                            />
                          </label>
                          <select name="is_active" defaultValue={x.is_active ? 'true' : 'false'}>
                            <option value="true">{tr('Active', 'نشط')}</option>
                            <option value="false">{tr('Inactive', 'غير نشط')}</option>
                          </select>
                          <button>{tr('Save service', 'حفظ الخدمة')}</button>
                        </form>
                      )}
                      {manager && page === 'employees' && x.role !== 'manager' && (
                        <>
                          <form onSubmit={(e) => submit(e, 'employees/' + x.id, 'PUT')}>
                            <label className="field">
                              <span>{label('name')}</span>
                              <input name="name" defaultValue={x.name} required />
                            </label>
                            <label className="field">
                              <span>{label('phone')}</span>
                              <input name="phone" defaultValue={x.phone} required />
                            </label>
                            <select name="role" defaultValue={x.role}>
                              <option value="staff">{label('staff')}</option>
                              <option value="technician">{label('technician')}</option>
                            </select>
                            <button>{tr('Save employee', 'حفظ الموظف')}</button>
                          </form>
                          <button
                            className="quiet"
                            onClick={() =>
                              api('employees/' + x.id + '/status', 'PATCH', {
                                is_active: !x.is_active,
                              })
                                .then(load)
                                .catch(() => {})
                            }
                          >
                            {x.is_active ? tr('Deactivate', 'تعطيل') : tr('Activate', 'تفعيل')}
                          </button>
                        </>
                      )}
                      {manager && page === 'settings' && (
                        <form onSubmit={(e) => submit(e, 'settings/' + x.key, 'PUT')}>
                          <label className="field">
                            <span>{label('value')}</span>
                            <input
                              name="value"
                              type="number"
                              min={x.key === 'booking_expiry_days' ? 1 : 0}
                              step={x.key === 'booking_expiry_days' ? 1 : '.01'}
                              defaultValue={x.value}
                              required
                            />
                          </label>
                          <button>{tr('Save setting', 'حفظ الإعداد')}</button>
                        </form>
                      )}
                    </article>
                  )
                )}
              </section>
              {selected && page === 'orders' && (
                <article className="order-detail" key={selected.id} ref={detail}>
                  <div className="detail-head">
                    <span className="device-icon">
                      <Icon name="laptop" />
                    </span>
                    <div>
                      <h3>
                        <bdi>
                          {selected.device?.brand} {selected.device?.model}
                        </bdi>
                      </h3>
                      <p className="order-number" dir="ltr">
                        {selected.order_number}
                      </p>
                    </div>
                    <button
                      type="button"
                      className="close"
                      aria-label={tr('Close order', 'إغلاق الطلب')}
                      onClick={() => S(null)}
                    >
                      <Icon name="close" />
                    </button>
                  </div>
                  <p className="detail-status">
                    {tr('Current status', 'الحالة الحالية')}:{' '}
                    <StatusBadge status={selected.status} label={label} />
                  </p>
                  <RepairSteps
                    status={selected.status}
                    source={selected.source}
                    unrepairable={selected.invoice?.type === 'inspection'}
                    label={label}
                  />
                  <p className="fault">
                    <bdi>{selected.fault_description}</bdi>
                  </p>
                  {staff &&
                    ['Received', 'Under Diagnosis', 'Waiting for Part', 'Under Repair'].includes(
                      selected.status
                    ) && (
                      <p className="hint">
                        {tr(
                          'The assigned technician updates repair progress.',
                          'الفنّي المعيّن على الطلب هو اللي بحدّث مراحل الصيانة.'
                        )}
                      </p>
                    )}
                  {staff &&
                    ['Ready', 'Unrepairable'].includes(selected.status) &&
                    !allowed.includes('Delivered') && (
                      <p className="hint">
                        {tr(
                          'Record invoice payment to enable delivery.',
                          'سجّل دفع الفاتورة حتى يتاح التسليم.'
                        )}
                      </p>
                    )}
                  {staff && selected.status === 'Booked' && (
                    <button
                      disabled={busy}
                      onClick={async () => {
                        try {
                          const j = await api('orders/' + selected.id + '/confirm', 'PATCH');
                          S(j.data);
                          await load();
                          await refreshOrder();
                        } catch {}
                      }}
                    >
                      {tr(
                        'Confirm booking to assign a technician',
                        'أكّد استلام الجهاز لتعيين فنّي'
                      )}
                    </button>
                  )}
                  {staff && !['Booked', 'Delivered', 'Cancelled'].includes(selected.status) && (
                    <Assignment
                      order={selected}
                      token={token}
                      tr={tr}
                      onAssign={async (technician_id) => {
                        try {
                          const j = await api('orders/' + selected.id + '/assign', 'PATCH', {
                            technician_id,
                          });
                          S({ ...selected, ...j.data });
                          await load();
                          await refreshOrder();
                          N(tr('Technician assigned', 'تم تعيين الفنّي'));
                        } catch {}
                      }}
                    />
                  )}
                  {staff &&
                    !selected.invoice &&
                    ['Ready', 'Unrepairable', 'Cancelled'].includes(selected.status) && (
                      <button
                        disabled={busy}
                        onClick={async () => {
                          try {
                            const j = await api('orders/' + selected.id + '/invoice', 'POST');
                            S({ ...selected, invoice: j.data });
                            load();
                          } catch {}
                        }}
                      >
                        {tr('Issue invoice', 'إصدار فاتورة')}
                      </button>
                    )}
                  {tech && selected.status === 'Received' && !selected.technician_id && (
                    <button
                      onClick={async () => {
                        try {
                          await api('orders/' + selected.id + '/claim', 'PATCH');
                          await refreshOrder();
                          await load();
                        } catch {}
                      }}
                    >
                      {tr('Claim', 'استلام الطلب')}
                    </button>
                  )}
                  {nextStatuses.length > 0 && (
                    <form
                      className="next-status"
                      key={selected.id + '-' + selected.status}
                      onSubmit={(e) => submit(e, 'orders/' + selected.id + '/status', 'PATCH')}
                    >
                      <label className="field">
                        <span>{tr('Next status', 'الحالة التالية')}</span>
                        <select name="status">
                          {nextStatuses.map((s) => (
                            <option key={s} value={s}>
                              {label(s)}
                            </option>
                          ))}
                        </select>
                      </label>
                      <button disabled={busy}>{tr('Change status', 'تغيير الحالة')}</button>
                    </form>
                  )}
                  {!tech && selected.invoice && (
                    <InvoicePanel
                      key={'invoice-' + selected.invoice.id}
                      invoice={selected.invoice}
                      token={token}
                      staff={staff}
                      tr={tr}
                      pay={async () => {
                        await api('invoices/' + selected.invoice.id + '/pay', 'PATCH');
                        await refreshOrder();
                        N(tr('Payment recorded', 'تم تسجيل الدفع'));
                      }}
                      download={() =>
                        download(
                          'invoices/' + selected.invoice.id + '/pdf',
                          selected.invoice.invoice_number + '.pdf'
                        )
                      }
                    />
                  )}
                  {(staff || tech) && (
                    <div className="panel" aria-label={tr('Diagnosis notes', 'ملاحظات التشخيص')}>
                      <h4>{tr('Diagnosis notes', 'ملاحظات التشخيص')}</h4>
                      {selected.notes?.length ? (
                        <ol className="notes">
                          {selected.notes.map((note) => {
                            const author =
                              note.technician?.name ||
                              note.technician_name ||
                              (staff && noteAuthors[note.technician_id]) ||
                              (Number(note.technician_id) === Number(user.id) ? user.name : null) ||
                              (note.technician_id
                                ? tr('Technician', 'الفنّي') + ' #' + note.technician_id
                                : tr('Unknown technician', 'فنّي غير معروف'));
                            return (
                              <li key={note.id}>
                                <strong>{author}</strong> · <time dir="ltr">{note.created_at}</time>
                                <p>
                                  <bdi>{note.note}</bdi>
                                </p>
                              </li>
                            );
                          })}
                        </ol>
                      ) : (
                        <p>{tr('No diagnosis notes yet.', 'لا توجد ملاحظات تشخيص بعد.')}</p>
                      )}
                      {editableCharges && (
                        <form
                          onSubmit={(e) =>
                            submit(e, 'orders/' + selected.id + '/notes', 'POST', (v) => ({
                              note: v.note.trim(),
                            }))
                          }
                        >
                          <label className="field">
                            <span>{label('note')}</span>
                            <input name="note" required maxLength={5000} pattern=".*\S.*" />
                          </label>
                          <button>{tr('Add note', 'إضافة ملاحظة')}</button>
                        </form>
                      )}
                    </div>
                  )}
                  {(editableCharges ||
                    selected.parts?.length > 0 ||
                    selected.services?.length > 0) && (
                    <div className="panel">
                      <h4>{tr('Parts and services', 'القطع والخدمات')}</h4>
                      {editableCharges && tech && (
                        <>
                          <form onSubmit={(e) => e.preventDefault()}>
                            <PartEntry
                              key={selected.id}
                              {...{ api, tr, label, selected, token, load, refreshOrder }}
                            />
                          </form>
                          <ServiceEntry
                            key={selected.id}
                            orderId={selected.id}
                            {...{ token, api, refreshOrder, label, tr }}
                          />
                        </>
                      )}
                      {selected.parts?.map((i) => (
                        <div className="charge" key={i.id}>
                          <p>
                            <strong>
                              {tr('Part', 'قطعة')} #{i.part_id} × {i.quantity}
                            </strong>{' '}
                            · {tr('Unit price', 'سعر الوحدة')} {Number(i.unit_price).toFixed(2)}
                          </p>
                          {tech && editableCharges && (
                            <button
                              className="quiet"
                              onClick={() =>
                                api('orders/' + selected.id + '/parts/' + i.id, 'DELETE')
                                  .then(refreshOrder)
                                  .catch(() => {})
                              }
                            >
                              {tr('Remove', 'حذف')}
                            </button>
                          )}
                        </div>
                      ))}
                      {selected.services?.map((i) => (
                        <form
                          className="charge"
                          key={i.id}
                          onSubmit={(e) =>
                            submit(
                              e,
                              'orders/' + selected.id + '/services/' + i.id,
                              'PUT',
                              (v) => ({
                                price: Number(v.price),
                                price_note: v.price_note,
                              })
                            )
                          }
                        >
                          <p>
                            <strong>
                              {i.custom_name || tr('Service', 'خدمة') + ' #' + i.service_id}
                            </strong>
                          </p>
                          {!selected.invoice && (staff || (tech && editableCharges)) ? (
                            <>
                              <label className="field">
                                <span>{label('price')}</span>
                                <input
                                  name="price"
                                  type="number"
                                  min="0"
                                  step=".01"
                                  defaultValue={i.price}
                                  required
                                />
                              </label>
                              <label className="field">
                                <span>{label('price_note')}</span>
                                <input name="price_note" defaultValue={i.price_note || ''} />
                              </label>
                              <button>{tr('Save', 'حفظ')}</button>
                            </>
                          ) : null}
                          {tech && editableCharges && (
                            <button
                              type="button"
                              className="quiet"
                              onClick={() =>
                                api('orders/' + selected.id + '/services/' + i.id, 'DELETE')
                                  .then(refreshOrder)
                                  .catch(() => {})
                              }
                            >
                              {tr('Remove', 'حذف')}
                            </button>
                          )}
                        </form>
                      ))}
                    </div>
                  )}
                  <div className="panel">
                    <button
                      className="quiet"
                      onClick={async () => {
                        try {
                          const j = await api('orders/' + selected.id + '/history');
                          S({ ...selected, history: j.data });
                        } catch {}
                      }}
                    >
                      {tr('Status history', 'سجل الحالات')}
                    </button>
                    {selected.history && (
                      <ul className="timeline">
                        {selected.history.map((h, i) => (
                          <li key={h.id} style={{ '--i': i }}>
                            <HistoryEntry entry={h} user={user} label={label} ar={ar} />
                          </li>
                        ))}
                      </ul>
                    )}
                  </div>
                  {allowed.includes('Cancelled') && (
                    <form
                      className="cancel"
                      onSubmit={(e) => submit(e, 'orders/' + selected.id + '/cancel', 'POST')}
                    >
                      <label className="field">
                        <span>{label('reason')}</span>
                        <input name="reason" required placeholder={tr('Reason', 'السبب')} />
                      </label>
                      <button className="danger">{tr('Cancel order', 'إلغاء الطلب')}</button>
                    </form>
                  )}
                </article>
              )}
            </div>
          </div>
        </>
      )}
    </main>
  );
}
createRoot(document.getElementById('root')).render(<App />);
