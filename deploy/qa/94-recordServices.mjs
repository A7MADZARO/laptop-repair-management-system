export default async function recordServices(
  s,
  { assert, api, manage, button, click, field, fill },
) {
  const { tech: p, order, service } = s;
  const path = 'orders/' + order.id;
  await p.reload();
  await manage(p, order);
  const form = p.locator('form').filter({ has: button(p, 'Add service') });
  const price = field(form, 'price');
  for (const value of ['-1', '']) {
    await field(form, 'custom_name').fill('Invalid');
    await price.fill(value);
    assert.equal(await price.evaluate((i) => i.validity.valid), false);
    await api(
      p,
      path + '/services',
      'POST',
      { custom_name: 'Invalid', price: value },
      422,
    );
  }
  assert.equal((await api(p, path)).data.services.length, 0);
  await field(form, 'service_id').selectOption(String(service.id));
  await fill(form, { price: '50.75', price_note: 'Agreed override' });
  const submit = async () =>
    (
      await click(
        p,
        'POST',
        path + '/services',
        button(form, 'Add service'),
        201,
      )
    ).data;
  const catalog = await submit();
  await fill(form, {
    custom_name: 'One-off labor',
    price: '8.50',
    price_note: 'Test custom',
  });
  const custom = await submit();
  await p.reload();
  const rows = (await manage(p, order)).services;
  assert.equal(rows.length, 2);
  const a = rows.find((x) => x.id === catalog.id),
    b = rows.find((x) => x.id === custom.id);
  assert.deepEqual(
    [a.service_id, Number(a.price), a.price_note],
    [service.id, 50.75, 'Agreed override'],
  );
  assert.deepEqual(
    [b.service_id, b.custom_name, Number(b.price), b.price_note],
    [null, 'One-off labor', 8.5, 'Test custom'],
  );
  await api(p, path + '/services/' + custom.id, 'DELETE', undefined, 204);
}
