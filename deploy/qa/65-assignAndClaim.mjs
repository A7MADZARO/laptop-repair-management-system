export default async function assignAndClaim(
  s,
  { assert, api, click, button, field, manage, visible, card },
) {
  const { tech, backup, staff, walk, order } = s;
  for (const p of [tech, backup, staff]) await p.reload();
  await manage(staff, order);
  const base = 'orders/' + order.id;
  await click(
    staff,
    'PATCH',
    base + '/confirm',
    button(staff, 'Confirm booking to assign a technician'),
  );
  await visible(staff, 'Current status: Received');
  for (const term of [
    s.phone,
    s.device.serial_number,
    order.order_number,
    'QA Owner',
  ]) {
    await field(tech, 'search').fill(term);
    await field(tech, 'unassigned').check();
    const list = await click(
      tech,
      'GET',
      'orders',
      button(tech, 'Search orders'),
    );
    assert.deepEqual(
      list.data.map((o) => o.id),
      [order.id],
    );
    await card(tech, order).waitFor();
  }
  await field(staff, 'technician').selectOption(String(s.backupUser.id));
  await click(staff, 'PATCH', base + '/assign', button(staff, 'Assign'));
  await visible(staff, 'Technician assigned');
  assert.equal((await api(staff, base)).data.technician_id, s.backupUser.id);
  await api(s.manager, base + '/assign', 'PATCH', {
    technician_id: s.techUser.id,
  });
  assert.equal((await api(staff, base)).data.technician_id, s.techUser.id);
  await click(tech, 'GET', 'orders', button(tech, 'Search orders'));
  await visible(tech, 'No records to display');
  await click(tech, 'GET', 'orders', button(tech, 'Clear filters'));
  await manage(tech, walk);
  await manage(backup, walk);
  const claim = 'orders/' + walk.id + '/claim';
  await click(tech, 'PATCH', claim, button(tech, 'Claim'));
  const denied = await click(
    backup,
    'PATCH',
    claim,
    button(backup, 'Claim'),
    409,
  );
  assert.equal(denied.message, 'Order already assigned');
  await visible(backup, 'Order already assigned');
  assert.equal(
    (await api(staff, 'orders/' + walk.id)).data.technician_id,
    s.techUser.id,
  );
}
