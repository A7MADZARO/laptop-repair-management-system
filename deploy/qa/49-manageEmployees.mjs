export default async function manageEmployees(
  s,
  {
    assert,
    page,
    login,
    click,
    nav,
    button,
    fill,
    field,
    link,
    slot,
    api,
    password,
  },
) {
  const m = (s.manager = await page());
  await login(m, 'manager@example.test');
  await click(m, 'GET', 'employees', nav(m, 'employees'));
  const form = m.locator('form').filter({ has: button(m, 'Create employee') });
  const email = 'second-tech@example.test';
  await fill(form, { name: 'Second Technician', email, phone: '0599912346' });
  await field(form, 'role').selectOption('technician');
  const { data: employee } = await click(
    m,
    'POST',
    'employees',
    button(form, 'Create employee'),
    201,
  );
  const url = await link(email, 'Activate your employee account');
  await slot();
  const activation = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify({ password, password_confirmation: password }),
    redirect: 'error',
  });
  assert.equal(activation.status, 200);
  const row = m.locator('article').filter({ hasText: email });
  await field(row, 'name').fill('Backup Technician');
  await click(
    m,
    'PUT',
    'employees/' + employee.id,
    button(row, 'Save employee'),
  );
  await row.getByText('Backup Technician', { exact: true }).first().waitFor();
  const path = 'employees/' + employee.id + '/status';
  await click(m, 'PATCH', path, button(row, 'Deactivate'));
  await slot();
  await api(null, 'auth/login', 'POST', { email, password }, 403);
  await click(m, 'PATCH', path, button(row, 'Activate'));
  for (const [key, mail] of [
    ['staff', 'staff@example.test'],
    ['tech', 'technician@example.test'],
    ['backup', email],
  ]) {
    const p = (s[key] = await page());
    s[key + 'User'] = await login(p, mail);
    assert.equal(await nav(p, 'employees').count(), 0);
    await api(p, 'employees', 'GET', undefined, 403);
  }
  assert.equal(s.backupUser.name, 'Backup Technician');
}
