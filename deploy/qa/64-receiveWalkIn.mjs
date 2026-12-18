export default async function receiveWalkIn(
  s,
  { assert, api, click, button, field, fill, card, visible },
) {
  const p = s.staff;
  const device = { brand: 'Dell', model: 'XPS', serial_number: 'DESK-064' };
  const payload = {
    customer_id: s.guest.id,
    device,
    fault_description: 'No video',
  };
  const bad = await api(
    p,
    'orders',
    'POST',
    { customer_id: s.guest.id, device: { brand: 'Dell', model: 'XPS' } },
    422,
  );
  for (const key of ['device.serial_number', 'fault_description'])
    assert(bad.errors[key]);
  const enter = () =>
    fill(p, {
      customer_id: s.guest.id,
      ...device,
      fault_description: 'No video',
    });
  await enter();
  const { data: o } = await click(
    p,
    'POST',
    'orders',
    button(p, 'Create order'),
    201,
  );
  assert(
    o.received_at && o.order_number && o.order_number !== s.order.order_number,
  );
  assert.equal(o.status, 'Received');
  await visible(card(p, o), 'Received');
  await enter();
  await button(p, 'Create order').click();
  await p.getByRole('alert').filter({ hasText: o.order_number }).waitFor();
  const other = await api(
    p,
    'orders',
    'POST',
    { ...payload, customer_id: s.owner.id },
    409,
  );
  assert(!JSON.stringify(other).includes(o.order_number));
  await api(p, 'orders/' + o.id + '/cancel', 'POST', { reason: 'Rescheduled' });
  const next = (s.walk = (await api(p, 'orders', 'POST', payload, 201)).data);
  assert.equal(next.device_id, o.device_id);
  assert.notEqual(next.order_number, o.order_number);
  assert.equal(
    (await api(p, 'devices?customer_id=' + s.guest.id)).data.length,
    1,
  );
}
