// Pipe php artisan route:list --path=api/v1 --json into this script.
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { json } from 'node:stream/consumers';

const spec = JSON.parse(
  await readFile(new URL('../../frontend/public/openapi.json', import.meta.url))
);
const routes = await json(process.stdin);
const prefix = '/api/v1';
assert.equal(spec.servers[0].url, prefix);
const expected = new Map();
for (const route of routes) {
  assert.ok(route.uri.startsWith('api/v1/'), route.uri);
  for (const method of route.method.split('|')) {
    if (method === 'HEAD') continue;
    expected.set(
      `${method} /${route.uri}`,
      route.middleware.some((m) => m.endsWith(':sanctum'))
    );
  }
}
const operations = new Map();
for (const [path, item] of Object.entries(spec.paths)) {
  for (const [method, operation] of Object.entries(item)) {
    if (!/^(get|post|put|patch|delete|options|head|trace)$/.test(method)) continue;
    const key = `${method.toUpperCase()} ${prefix}${path}`;
    operations.set(
      key,
      (operation.security ?? spec.security).some((s) => 'bearerAuth' in s)
    );
    if (operation.responses[204]) {
      assert.ok(!operation.responses[204].content, `${key} must have no 204 body`);
    }
  }
}
assert.ok(expected.size > 0);
assert.deepEqual(operations, expected, 'Method, path or bearer requirements differ');
console.log(`Matched ${expected.size} Laravel operations, including bearer requirements`);
