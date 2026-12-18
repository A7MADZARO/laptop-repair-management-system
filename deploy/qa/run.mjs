// Local-only. Based on Ahmad Zaro's final-frontend-regression review workflow.
// Run against a freshly seeded testing DB, local Mailpit and the built UI.
import assert from 'node:assert/strict';
import { chromium } from 'playwright';
import { readdir, readFile, writeFile } from 'node:fs/promises';
import { setTimeout as delay } from 'node:timers/promises';

const origin = 'http://127.0.0.1:8080';
const mail = 'http://127.0.0.1:8025/api/v1/';
const password = process.env.DEMO_PASSWORD;
assert(
  password && process.env.APP_ENV === 'testing',
  'Use disposable testing fixtures',
);
const ready = await (await fetch(origin + '/api/v1/ready')).json();
assert.equal(ready.status, 'ready');
assert.equal(ready.revision, 'local', 'Refusing a deployed build');
const browser = await chromium.launch({ channel: 'chrome' });
const errors = [],
  cancelled = [],
  httpErrors = new Set();
const button = (p, name) => p.getByRole('button', { name, exact: true });
const nav = (p, name) => button(p.locator('nav'), name);
const field = (p, key) => p.locator('[name="' + key + '"]');
const card = (p, o) =>
  p.locator('section > article').filter({ hasText: o.order_number });
const visible = (p, text) =>
  p.getByText(text, { exact: true }).first().waitFor();

async function page() {
  const p = await browser.newPage({
    baseURL: origin,
    viewport: { width: 1280, height: 900 },
  });
  p.setDefaultTimeout(12000);
  p.on('pageerror', (e) => errors.push(e.name));
  p.on('requestfailed', (req) => {
    const info =
      req.method() +
      ' ' +
      new URL(req.url()).pathname +
      ' ' +
      req.failure()?.errorText;
    if (info.endsWith('ERR_ABORTED')) cancelled.push(info);
    else errors.push(info);
  });
  p.on('response', (r) => {
    if (r.status() >= 400) httpErrors.add(r);
  });
  await p.goto('/');
  return p;
}
async function fill(p, values) {
  for (const [key, value] of Object.entries(values))
    await field(p, key).fill(String(value));
}
async function click(p, method, path, control, status = 200) {
  const [r] = await Promise.all([
    p.waitForResponse(
      (r) =>
        r.request().method() === method &&
        new URL(r.url()).pathname === '/api/v1/' + path,
    ),
    control.click(),
  ]);
  assert.equal(r.status(), status, method + ' ' + path);
  httpErrors.delete(r);
  return status === 204 ? null : r.json();
}
async function api(p, path, method = 'GET', data, status = 200) {
  const headers = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  };
  if (p)
    headers.Authorization =
      'Bearer ' + (await p.evaluate(() => sessionStorage.getItem('token')));
  const r = await fetch(origin + '/api/v1/' + path, {
    method,
    headers,
    body: JSON.stringify(data),
    redirect: 'error',
  });
  assert.equal(r.status, status, method + ' ' + path);
  if (status !== 204) {
    assert.match(r.headers.get('content-type'), /application\/json/);
    return r.json();
  }
}
// Laravel shares a five-request window across public routes. Reserve slots
// before each attempt and let each request age out naturally.
const times = [];
async function slot() {
  if (times.length === 5)
    await delay(Math.max(0, times.shift() + 62000 - Date.now()));
  times.push(Date.now());
}
async function login(p, email) {
  await fill(p, { email, password });
  await slot();
  const { user } = await click(p, 'POST', 'auth/login', button(p, 'Login'));
  await p.locator('nav').waitFor();
  return user;
}
async function link(email, subject, count = 1) {
  const list = (
    await (await fetch(mail + 'messages?limit=100')).json()
  ).messages.filter(
    (m) => m.Subject === subject && m.To.some((t) => t.Address === email),
  );
  assert.equal(list.length, count);
  const body = await (await fetch(mail + 'message/' + list[0].ID)).json();
  const url = new URL(body.Text.match(/https?:\/\/[^\s<>]+/)[0]);
  assert.equal(url.origin, origin);
  return url;
}
async function manage(p, o) {
  const result = await click(
    p,
    'GET',
    'orders/' + o.id,
    button(card(p, o), 'Manage'),
  );
  await visible(p, 'Current status: ' + result.data.status);
  return result.data;
}
async function change(p, o, status) {
  await field(p, 'status').selectOption(status);
  await click(
    p,
    'PATCH',
    'orders/' + o.id + '/status',
    button(p, 'Change status'),
  );
  await visible(p, 'Current status: ' + status);
}
async function pdf(p, label, file) {
  const [download] = await Promise.all([
    p.waitForEvent('download'),
    button(p, label).click(),
  ]);
  const bytes = await readFile(await download.path());
  assert.equal(bytes.subarray(0, 5).toString(), '%PDF-');
  assert(bytes.length > 500);
  if (process.env.QA_PDF_DIR)
    await writeFile(process.env.QA_PDF_DIR + '/' + file + '.pdf', bytes);
}
const tools = {
  assert,
  button,
  nav,
  field,
  card,
  visible,
  page,
  fill,
  click,
  api,
  slot,
  login,
  link,
  manage,
  change,
  pdf,
  password,
};
const state = {};
try {
  console.log('Chrome', browser.version(), '1280x900');
  const names = await readdir(new URL('.', import.meta.url));
  const ids = process.argv.slice(2);
  assert(ids.length, 'Supply ordered Jira numbers, starting with 45');
  for (const id of ids) {
    const name = names.find(
      (n) => n.startsWith(id + '-') && n.endsWith('.mjs'),
    );
    assert(name, 'Missing stage SCRUM-' + id);
    const { default: run } = await import('./' + name);
    await run(state, tools);
    assert.deepEqual(errors, []);
    assert.deepEqual(
      [...httpErrors].map((r) => [new URL(r.url()).pathname, r.status()]),
      [],
    );
    console.log('PASS SCRUM-' + id, run.name);
  }
} finally {
  console.log(
    'Browser exceptions/network errors',
    errors,
    'Aborted requests',
    cancelled,
  );
  await browser.close();
}
