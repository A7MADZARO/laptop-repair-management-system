export default async function settleInvoice(
  s,
  { assert, api, manage, change, button, click, visible, pdf },
) {
  const { tech, staff, customer: p, order, other } = s;
  const path = 'orders/' + order.id;
  await p.reload();
  assert.equal((await manage(p, order)).invoice, null);
  assert.equal(await button(p, 'Save PDF').count(), 0);
  await change(tech, order, 'Ready');
  const locked = async () => {
    await api(
      tech,
      path + '/parts',
      'POST',
      { part_id: s.part.id, quantity: 1 },
      409,
    );
    await api(tech, path + '/parts/' + s.line.id, 'DELETE', undefined, 409);
    assert.equal(
      Number(
        (await api(s.manager, 'parts')).data.find((x) => x.id === s.part.id)
          .quantity,
      ),
      3,
    );
  };
  await locked();
  await staff.reload();
  await manage(staff, order);
  const { data: inv } = await click(
    staff,
    'POST',
    path + '/invoice',
    button(staff, 'Issue invoice'),
    201,
  );
  assert.equal(Number(inv.total_amount), 75.25);
  assert.equal(inv.items.length, 2);
  const bill = 'invoices/' + inv.id;
  for (const suffix of ['', '/pdf'])
    await api(other, bill + suffix, 'GET', undefined, 403);
  await p.reload();
  await manage(p, order);
  await visible(p, 'Total 75.25');
  await visible(p, inv.invoice_number);
  await visible(p, '24.50');
  await visible(p, '50.75');
  await pdf(p, 'Save PDF', 'invoice-en');
  await button(p, 'العربية').click();
  await p.waitForFunction(
    () =>
      document.documentElement.dir === 'rtl' &&
      document.documentElement.lang === 'ar',
  );
  await p.setViewportSize({ width: 390, height: 844 });
  await visible(p, 'محل صيانة اللابتوب');
  await pdf(p, 'حفظ PDF', 'invoice-ar');
  await button(p, 'English').click();
  await p.waitForFunction(
    () =>
      document.documentElement.dir === 'ltr' &&
      document.documentElement.lang === 'en',
  );
  const snapshot = async () =>
    Promise.all(
      [path, path + '/history', bill, 'parts'].map((k) => api(staff, k)),
    );
  const before = await snapshot();
  await api(staff, path + '/status', 'PATCH', { status: 'Delivered' }, 409);
  assert.deepEqual(await snapshot(), before);
  assert.equal(
    await staff.locator('select[name=status] option[value=Delivered]').count(),
    0,
  );
  await click(staff, 'PATCH', bill + '/pay', button(staff, 'Record payment'));
  await visible(staff, 'Payment recorded');
  await change(staff, order, 'Delivered');
  await locked();
  await p.reload();
  await manage(p, order);
  await visible(p, 'Current status: Delivered');
  assert.equal((await api(p, bill)).data.status, 'paid');
  await pdf(p, 'Save PDF', 'invoice-paid-en');
  const events = (await api(p, path + '/history')).data;
  assert.deepEqual(
    events.map((e) => e.to_status),
    [
      'Booked',
      'Received',
      'Under Diagnosis',
      'Waiting for Part',
      'Under Repair',
      'Ready',
      'Delivered',
    ],
  );
  assert(
    events.every(
      (e, i) =>
        e.changed_at &&
        e.changed_by &&
        e.from_status === (i ? events[i - 1].to_status : null),
    ),
  );
  console.log(
    'Stock 3, invoice 75.25, unpaid rejection unchanged, 7 events, paid delivery; mobile 390x844 RTL/LTR',
  );
}
