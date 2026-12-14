import { chromium } from 'playwright';
import assert from 'node:assert/strict';

const baseURL = 'http://127.0.0.1:8080';
const browser = await chromium.launch({ channel: 'chrome' });
async function login(role) {
  const page = await browser.newPage({ baseURL });
  await page.goto('/');
  await page.fill('input[name=email]', role + '@example.test');
  await page.fill('input[name=password]', process.env.DEMO_PASSWORD);
  const orders = page.waitForResponse(r => r.url().endsWith('/api/v1/orders'));
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  assert.equal((await orders).status(), 200);
  return page;
}
try {
  const customer = await login('customer');
  const serial = 'E2E-' + Date.now();
  const fields = { brand: 'Dell', model: 'Latitude', serial_number: serial, fault_description: 'No power' };
  for (const [name, value] of Object.entries(fields)) {
    await customer.fill('input[name=' + name + ']', value);
  }
  const creation = customer.waitForResponse(r => r.url().endsWith('/orders') && r.request().method() === 'POST');
  await customer.getByRole('button', { name: 'Create order', exact: true }).click();
  const response = await creation;
  assert.equal(response.status(), 201);
  const { data } = await response.json();
  const path = '/api/v1/orders/' + data.id + '/confirm';
  const denied = await customer.evaluate(async url => {
    const result = await fetch(url, { method: 'PATCH', headers: {
      Authorization: 'Bearer ' + sessionStorage.getItem('token'), Accept: 'application/json'
    } });
    return result.status;
  }, path);
  assert.equal(denied, 403);
  const staff = await login('staff');
  const card = page => page.locator('article').filter({ hasText: data.order_number }).first();
  await card(staff).getByText('Manage', { exact: true }).click();
  const confirmation = staff.waitForResponse(r => r.url().endsWith(path));
  await staff.getByText('Confirm booking to assign a technician', { exact: true }).click();
  assert.equal((await confirmation).status(), 200);
  await customer.reload();
  await card(customer).getByText('Received', { exact: true }).first().waitFor();
  await customer.goto('/docs.html');
  await customer.locator('.swagger-ui .opblock').first().waitFor();
} finally {
  await browser.close();
}
