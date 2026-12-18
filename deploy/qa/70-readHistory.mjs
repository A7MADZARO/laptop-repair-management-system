export default async function readHistory(
  s,
  { assert, api, button, click, manage, visible },
) {
  const { customer, staff, tech, order } = s;
  const path = 'orders/' + order.id + '/history';
  const expected = [
    [null, 'Booked', s.owner.id],
    ['Booked', 'Received', s.staffUser.id],
    ['Received', 'Under Diagnosis', s.techUser.id],
  ];
  for (const p of [customer, staff, tech]) {
    await p.reload();
    await manage(p, order);
    const { data } = await click(p, 'GET', path, button(p, 'Status history'));
    assert.deepEqual(
      data.map((h) => [h.from_status, h.to_status, h.changed_by]),
      expected,
    );
    const rows = p.locator('article ul li:has(time)');
    await rows.nth(2).waitFor();
    assert.equal(await rows.count(), 3);
    for (const [i, h] of data.entries()) {
      const row = rows.nth(i);
      const label = h.from_status
        ? h.from_status + ' → ' + h.to_status
        : h.to_status;
      await visible(row, label);
      assert(h.changed_at && (!i || h.changed_at >= data[i - 1].changed_at));
      await visible(row, h.changed_at);
      const actor = [s.owner, s.staffUser, s.techUser][i];
      const text = await row.innerText();
      assert(text.includes(actor.name) || text.includes('User #' + actor.id));
    }
  }
  await api(s.other, path, 'GET', undefined, 404);
}
