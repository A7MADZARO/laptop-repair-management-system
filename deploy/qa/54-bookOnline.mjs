export default async function bookOnline(
  s,
  { assert, page, login, api, fill, click, button, field, card, visible },
) {
  const p = s.customer;
  const device = (s.device = {
    brand: 'Dell',
    model: 'Latitude',
    serial_number: 'ONLINE-054',
  });
  const payload = (s.payload = { device, fault_description: 'Power fault' });
  await fill(p, { brand: 'Dell', model: 'Latitude' });
  await button(p, 'Create order').click();
  for (const key of ['serial_number', 'fault_description'])
    assert(await field(p, key).evaluate((i) => i.validity.valueMissing));
  assert.equal((await api(p, 'orders')).data.length, 0);
  await fill(p, { ...device, fault_description: payload.fault_description });
  const o = (s.order = (
    await click(p, 'POST', 'orders', button(p, 'Create order'), 201)
  ).data);
  assert.equal(o.status, 'Booked');
  assert(o.order_number);
  await visible(card(p, o), 'Booked');
  await fill(p, { ...device, fault_description: 'Repeat' });
  const duplicate = await click(
    p,
    'POST',
    'orders',
    button(p, 'Create order'),
    409,
  );
  assert.equal(duplicate.order_number, o.order_number);
  await p
    .getByText('This device already has an open order', { exact: false })
    .first()
    .waitFor();
  const other = (s.other = await page());
  s.otherUser = await login(other, 'customer@example.test');
  const conflict = await api(other, 'orders', 'POST', payload, 409);
  assert(!JSON.stringify(conflict).includes(o.order_number));
  assert(!conflict.order_url);
  await p.reload();
  await visible(card(p, o), device.serial_number);
  assert.equal((await api(p, 'orders')).data.length, 1);
}
