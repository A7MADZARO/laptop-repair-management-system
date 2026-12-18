export default async function registerWalkIn(
  s,
  { assert, click, button, nav, fill, field, link, api },
) {
  const p = s.staff;
  await click(p, 'GET', 'customers', nav(p, 'customers'));
  const form = p.locator('form').filter({ has: button(p, 'Create customer') });
  const guest = { name: 'Desk Guest', phone: '0599912347' };
  await fill(form, guest);
  const { data } = await click(
    p,
    'POST',
    'customers',
    button(form, 'Create customer'),
    201,
  );
  s.guest = data;
  const pick = button(p, 'Use customer #' + data.id);
  await pick.waitFor();
  await fill(form, guest);
  await button(form, 'Create customer').click();
  await pick.waitFor();
  assert.equal((await api(p, 'customers?search=' + guest.phone)).total, 1);
  await click(p, 'GET', 'orders', pick);
  assert.equal(await field(p, 'customer_id').inputValue(), String(data.id));
  const email = 'desk@example.test';
  const customer = { name: 'Desk Online', phone: '0599912348', email };
  const created = await api(p, 'customers', 'POST', customer, 201);
  const same = await api(p, 'customers', 'POST', {
    ...customer,
    phone: '0599912349',
  });
  assert.equal(same.data.id, created.data.id);
  const invite = await link(email, 'Activate your customer account');
  assert(
    invite.pathname.includes('/customers/' + created.data.id + '/activate'),
  );
}
