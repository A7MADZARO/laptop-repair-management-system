export default async function manageCatalog(
  s,
  { assert, api, nav, click, button, field, fill, manage },
) {
  const { manager: m, tech: t, staff, guest, order } = s;
  await click(m, 'GET', 'services', nav(m, 'services'));
  const form = m.locator('form').filter({ has: button(m, 'Add service') });
  await fill(form, { name: 'Connector work', approx_price: 55 });
  const service = (s.service = (
    await click(m, 'POST', 'services', button(form, 'Add service'), 201)
  ).data);
  const row = m.locator('section > article').filter({ hasText: service.name });
  await field(row, 'approx_price').fill('60');
  await click(m, 'PUT', 'services/' + service.id, button(row, 'Save service'));
  const retired = (
    await api(
      m,
      'services',
      'POST',
      { name: 'Old labor', approx_price: 30 },
      201,
    )
  ).data;
  const path = 'orders/' + order.id + '/services';
  const line = (
    await api(t, path, 'POST', { service_id: retired.id, price: 28 }, 201)
  ).data;
  await api(m, 'services/' + retired.id, 'PUT', {
    name: retired.name,
    approx_price: 30,
    is_active: false,
  });
  assert.deepEqual((await api(t, 'orders/' + order.id)).data.services, [line]);
  await api(t, path, 'POST', { service_id: retired.id, price: 20 }, 422);
  await t.reload();
  await manage(t, order);
  const list = field(t, 'service_id');
  await list.selectOption(String(service.id));
  assert.equal(
    await list.locator('option[value="' + retired.id + '"]').count(),
    0,
  );
  assert.equal(Number(await field(t, 'price').first().inputValue()), 60);
  await api(t, path + '/' + line.id, 'DELETE', undefined, 204);
  const bills = [];
  for (const value of [20, 25]) {
    await api(m, 'settings/inspection_fee', 'PUT', { value });
    const { data: o } = await api(
      staff,
      'orders',
      'POST',
      {
        customer_id: guest.id,
        device: { brand: 'Dell', model: 'Pro', serial_number: 'FEE-' + value },
        fault_description: 'Inspect',
      },
      201,
    );
    const route = 'orders/' + o.id;
    await api(t, route + '/claim', 'PATCH');
    for (const status of ['Under Diagnosis', 'Unrepairable'])
      await api(t, route + '/status', 'PATCH', { status });
    const invoice = (
      await api(staff, route + '/invoice', 'POST', undefined, 201)
    ).data;
    assert.equal(Number(invoice.total_amount), value);
    bills.push(invoice.id);
  }
  for (const [i, id] of bills.entries()) {
    const { data } = await api(staff, 'invoices/' + id);
    assert.equal(Number(data.total_amount), [20, 25][i]);
  }
  s.inspection = bills[0];
}
