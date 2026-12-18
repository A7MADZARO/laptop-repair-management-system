export default async function diagnose(
  s,
  { assert, api, button, click, manage, visible, change, field },
) {
  const { tech, backup, customer, order } = s;
  const path = 'orders/' + order.id;
  await manage(tech, order);
  const invalid = await api(
    tech,
    path + '/status',
    'PATCH',
    { status: 'Ready' },
    422,
  );
  assert.equal(invalid.message, 'Status change not allowed');
  assert.equal((await api(customer, path)).data.status, 'Received');
  await api(
    backup,
    path + '/status',
    'PATCH',
    { status: 'Under Diagnosis' },
    403,
  );
  await api(backup, path + '/notes', 'POST', { note: 'Wrong owner' }, 403);
  await api(tech, path + '/notes', 'POST', { note: '' }, 422);
  await change(tech, order, 'Under Diagnosis');
  const note = 'Loose power connector';
  await field(tech, 'note').fill(note);
  const result = await click(
    tech,
    'POST',
    path + '/notes',
    button(tech, 'Add note'),
    201,
  );
  assert(result.data.created_at);
  await tech.reload();
  await manage(tech, order);
  const notes = tech.locator('[aria-label="Diagnosis notes"]');
  await visible(notes, note);
  await visible(notes, s.techUser.name);
  await visible(notes, result.data.created_at);
  await customer.reload();
  const copy = await manage(customer, order);
  assert.equal(copy.status, 'Under Diagnosis');
  assert(!copy.notes);
}
