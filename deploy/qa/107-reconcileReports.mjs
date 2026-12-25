export default async function reconcileReports(
  s,
  { assert, api, nav, button, click, fill, visible, pdf },
) {
  const { manager: m, staff, customer, tech } = s;
  await api(staff, 'invoices/' + s.inspection + '/pay', 'PATCH');
  const part = async (name, quantity) =>
    (await api(m, 'parts', 'POST', { name, quantity, unit_price: 50 }, 201))
      .data;
  await part('Empty slot', 0);
  const retired = await part('Retired cable', 10);
  await api(m, 'parts/' + retired.id + '/status', 'PATCH', {
    is_active: false,
  });
  // Ensure the overall average cannot be confused with a single status row.
  const quick = (
    await api(
      staff,
      'orders',
      'POST',
      {
        customer_id: s.guest.id,
        device: { brand: 'Dell', model: 'Test', serial_number: 'QUICK-107' },
        fault_description: 'Short repair',
      },
      201,
    )
  ).data;
  const walkPath = 'orders/' + quick.id;
  await api(tech, walkPath + '/claim', 'PATCH');
  for (const status of ['Under Diagnosis', 'Under Repair', 'Ready']) {
    if (status === 'Ready')
      await api(tech, walkPath + '/services', 'POST', { custom_name: 'Labour', price: 10 }, 201);
    await api(tech, walkPath + '/status', 'PATCH', { status });
  }
  const date = new Date().toISOString().slice(0, 10);
  const missing = [];
  for (const type of ['orders', 'revenue', 'stock']) {
    const path = 'reports/' + type;
    let report = await click(m, 'GET', path, nav(m, path));
    if (type !== 'stock') {
      await fill(m, { from: date, to: date });
      report = await click(m, 'GET', path, button(m, 'Apply dates'));
    }
    const { data, summary } = report;
    const cards = m.locator('section > article');
    await cards.nth(data.length - 1).waitFor();
    assert.equal(await cards.count(), data.length);
    for (const [i, row] of data.entries()) {
      for (const [key, value] of Object.entries(row)) {
        if (value === null) continue;
        const label = cards
          .nth(i)
          .locator('dt')
          .filter({ hasText: new RegExp('^' + key + '$') });
        assert.equal(
          await label.locator('xpath=following-sibling::dd[1]').innerText(),
          String(value),
        );
      }
    }
    if (type === 'orders') {
      assert.equal(summary.total, 8);
      assert.deepEqual(
        Object.fromEntries(data.map((r) => [r.status, Number(r.total)])),
        {
          Booked: 2,
          Cancelled: 1,
          Delivered: 1,
          Received: 1,
          Ready: 1,
          Unrepairable: 2,
        },
      );
      const seconds = [];
      const time = (v) => Date.parse(v.replace(' ', 'T') + 'Z');
      for (const o of [s.order, quick]) {
        const order = 'orders/' + o.id;
        const received = (await api(staff, order)).data.received_at;
        const ready = (await api(staff, order + '/history')).data.find(
          (h) => h.to_status === 'Ready',
        ).changed_at;
        seconds.push((time(ready) - time(received)) / 1000);
      }
      const hours = seconds.reduce((a, b) => a + b) / 7200;
      assert.equal(summary.average_repair_time, Math.round(hours * 100) / 100);
      console.log(
        'Seconds to Ready',
        seconds,
        'Orders on screen',
        await cards.allInnerTexts(),
      );
      const screen = await m.locator('body').innerText();
      if (
        !screen.includes(String(summary.average_repair_time)) &&
        !screen.includes(hours.toFixed(2))
      )
        missing.push('Range-wide mean missing from UI');
      assert(Number.isFinite(summary.average_repair_time));
    }
    if (type === 'revenue') {
      assert.equal(summary.revenue, '95.25');
      assert.deepEqual(data.map((r) => [r.type, r.revenue]).sort(), [
        ['inspection', '20.00'],
        ['repair', '75.25'],
      ]);
      console.log('Revenue on screen', await cards.allInnerTexts());
      if (!(await m.locator('body').innerText()).includes(summary.revenue))
        missing.push('Combined paid revenue 95.25 missing from UI');
    }
    if (type === 'stock') {
      assert.equal(summary.stock_value, '549.00');
      assert.deepEqual(
        data.map((r) => [r.name, r.quantity]),
        [
          ['Demo SSD', 10],
          ['QA Cable', 3],
          ['QA Socket', 1],
          ['Empty slot', 0],
        ],
      );
      await visible(cards.filter({ hasText: 'Empty slot' }), 'Out of stock');
    }
    console.log(type, summary);
    if (process.env.QA_PDF_DIR)
      await m.screenshot({
        path: process.env.QA_PDF_DIR + '/' + type + '-screen.png',
        fullPage: true,
      });
    for (const p of [customer, staff, tech])
      for (const suffix of ['', '?format=pdf'])
        await api(p, path + suffix, 'GET', undefined, 403);
    await pdf(m, 'Download PDF', type + '-en');
    await button(m, 'العربية').click();
    await pdf(m, 'تنزيل PDF', type + '-ar');
    await button(m, 'English').click();
  }
  assert.deepEqual(missing, []);
}
