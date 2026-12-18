export default async function verifyCustomer(
  s,
  { assert, page, button, fill, click, visible, slot, link, login, password },
) {
  const p = (s.customer = await page());
  const email = (s.email = 'owner@example.test'),
    phone = (s.phone = '0599912345');
  async function register(status) {
    await button(p, 'Register').click();
    const form = p
      .locator('form')
      .filter({ has: p.locator('[name=password_confirmation]') });
    await fill(form, {
      name: 'QA Owner',
      email,
      phone,
      password,
      password_confirmation: password,
    });
    await slot();
    return click(p, 'POST', 'auth/register', button(form, 'Register'), status);
  }
  const result = await register(201);
  assert.equal(result.data.email_verified, false);
  await visible(p, 'Registration successful. Check your email.');
  const subject = 'Verify your account';
  const first = await link(email, subject);
  assert(
    Math.abs(
      Number(first.searchParams.get('expires')) - Date.now() / 1000 - 86400,
    ) < 60,
  );
  const conflict = await register(422);
  assert.equal(conflict.errors.email[0], 'This email is already registered');
  await visible(
    p,
    'This email is already registered. Sign in or request a new link.',
  );
  await button(p, 'Resend verification link').click();
  await click(
    p,
    'POST',
    'auth/resend-verification',
    button(p, 'Send new link'),
    202,
  );
  const url = await link(email, subject, 2);
  assert(url.href !== first.href);
  for (const status of [200, 409]) {
    const response = await fetch(url, { redirect: 'error' });
    assert.equal(response.status, status);
  }
  s.owner = await login(p, email);
  assert.equal(s.owner.id, result.data.id);
}
