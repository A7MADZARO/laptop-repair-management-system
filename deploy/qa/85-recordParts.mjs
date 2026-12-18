export default async function recordParts(
  s,
  { assert, api, field, button, click, change, visible, manage },
) {
  const { manager, tech: p, order } = s;
  const part = async (name, quantity) =>
    (
      await api(
        manager,
        'parts',
        'POST',
        { name, quantity, unit_price: 12.25 },
        201,
      )
    ).data;
  const cable = (s.part = await part('QA Cable', 5));
  const scarce = await part('QA Socket', 1);
  const stock = async (part) =>
    Number(
      (await api(manager, 'parts')).data.find((x) => x.id === part.id).quantity,
    );
  const path = 'orders/' + order.id + '/parts';
  async function choose(item, n) {
    await field(p, 'part_id').selectOption(String(item.id));
    await field(p, 'quantity').fill(String(n));
  }
  await p.reload();
  await manage(p, order);
  await choose(scarce, 2);
  await visible(p, 'Insufficient stock');
  assert(await button(p, 'Add part to order').isDisabled());
  await api(p, path, 'POST', { part_id: scarce.id, quantity: 2 }, 409);
  assert.equal(await stock(scarce), 1);
  await click(
    p,
    'PATCH',
    'orders/' + order.id + '/status',
    button(p, 'Set Waiting for Part'),
  );
  await visible(p, 'Current status: Waiting for Part');
  await change(p, order, 'Under Repair');
  async function add(n) {
    await choose(cable, n);
    const result = await click(
      p,
      'POST',
      path,
      button(p, 'Add part to order'),
      201,
    );
    await button(p, 'Remove').first().waitFor();
    return result.data;
  }
  const wrong = await add(1);
  assert.equal(await stock(cable), 4);
  await click(
    p,
    'DELETE',
    path + '/' + wrong.id,
    button(p, 'Remove').first(),
    204,
  );
  await button(p, 'Remove').first().waitFor({ state: 'detached' });
  assert.equal(await stock(cable), 5);
  const line = (s.line = await add(2));
  assert.equal(Number(line.quantity), 2);
  assert.equal(Number(line.unit_price), 12.25);
  assert.equal(await stock(cable), 3);
  await p.getByText('Unit price 12.25', { exact: false }).first().waitFor();
  assert.equal((await api(p, 'orders/' + order.id)).data.parts[0].id, line.id);
}
