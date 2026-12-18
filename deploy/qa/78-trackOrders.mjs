export default async function trackOrders(
  s,
  { assert, api, visible, button, card, click, login, manage, field },
) {
  const { customer: p, other, order } = s;
  await visible(other, 'You have no repairs yet.');
  await button(other, 'Book a repair').click();
  await other.waitForFunction(() => document.activeElement?.name === 'brand');
  const book = async (actor, serial_number) =>
    (
      await api(
        actor,
        'orders',
        'POST',
        {
          device: { ...s.device, serial_number },
          fault_description: 'Test screen',
        },
        201,
      )
    ).data;
  const foreign = await book(other, 'PRIVATE-078');
  const second = await book(p, 'SECOND-078');
  assert.notEqual(order.order_number, second.order_number);
  await click(p, 'POST', 'auth/logout', button(p, 'Logout'), 204);
  await login(p, s.email);
  const orders = (await api(p, 'orders')).data;
  assert.deepEqual(
    orders.map((o) => o.id),
    [second.id, order.id],
  );
  for (const o of orders) {
    const row = card(p, o);
    await visible(row, o.device.serial_number);
    await visible(row, o.status);
    await visible(row, 'Last update');
    await visible(row, o.updated_at || o.created_at);
    assert((await row.innerText()).includes('Dell Latitude'));
  }
  assert.equal(await card(p, foreign).count(), 0);
  await api(p, 'orders/' + foreign.id, 'GET', undefined, 404);
  // Login, Manage and Status history are the only navigation clicks.
  await manage(p, order);
  await click(
    p,
    'GET',
    'orders/' + order.id + '/history',
    button(p, 'Status history'),
  );
  await p.locator('article ul li time').first().waitFor();
  await p.getByText('Repair email language', { exact: true }).click();
  await field(p, 'preferred_language').selectOption('ar');
  await click(p, 'PATCH', 'auth/me', button(p, 'Save preference'));
  await p.reload();
  await p.getByText('Repair email language', { exact: true }).click();
  assert.equal(await field(p, 'preferred_language').inputValue(), 'ar');
}
