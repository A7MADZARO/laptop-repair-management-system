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
const rolePattern = /^(?:role|App\\Http\\Middleware\\Role):(.+)$/;
for (const route of routes) {
  assert.ok(route.uri.startsWith('api/v1/'), route.uri);
  for (const method of route.method.split('|')) {
    if (method === 'HEAD') continue;
    const middleware = route.middleware;
    const groups = middleware.map((m) => m.match(rolePattern)).filter(Boolean);
    assert.ok(groups.length <= 1, `Multiple role gates on ${route.uri}`);
    expected.set(`${method} /${route.uri}`, {
      bearer: middleware.some((m) => m.endsWith(':sanctum')),
      roles: groups.length ? groups[0][1].split(',').sort() : [],
    });
  }
}
const operations = new Map();
for (const [path, item] of Object.entries(spec.paths)) {
  for (const [method, operation] of Object.entries(item)) {
    if (!/^(get|post|put|patch|delete|options|head|trace)$/.test(method)) continue;
    const key = `${method.toUpperCase()} ${prefix}${path}`;
    const security = operation.security ?? spec.security ?? [];
    const roles = operation['x-route-roles'] ?? [];
    assert.ok(Array.isArray(roles), `${key} must declare roles as an array`);
    operations.set(key, {
      bearer: security.length > 0 && security.every((s) => 'bearerAuth' in s),
      roles: [...roles].sort(),
    });
    for (const [status, response] of Object.entries(operation.responses)) {
      const resolved = response.$ref
        ? spec.components.responses[response.$ref.split('/').pop()]
        : response;
      assert.ok(resolved, `${key} ${status} has an unknown response`);
      if (status === '204') {
        assert.ok(!resolved.content, `${key} must have no 204 body`);
      } else {
        assert.ok(
          Object.keys(resolved.content ?? {}).length,
          `${key} ${status} needs a media type`
        );
      }
    }
  }
}
assert.ok(expected.size > 0);
assert.deepEqual(operations, expected, 'Method, path, bearer or route role requirements differ');
console.log(
  `Matched ${expected.size} Laravel operations, including bearer and route role requirements`
);
