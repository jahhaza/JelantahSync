// T-06 Hak akses — jalankan lewat MCP Playwright (browser_run_code_unsafe, filename=tools/acceptance/t06_access.js).
// Server di http://127.0.0.1:8001 dengan data seeder (admin, operator SWK-001..005, collector; sandi "password").
async (page) => {
  const B = globalThis.process?.env?.JS_BASE_URL ?? 'http://127.0.0.1:8001';
  const routes = ['/swk', '/devices', '/vendors', '/cards', '/anomalies', '/batches', '/reports/monthly', '/metrics',
    '/recommendations', '/routes', '/audit-logs', '/offtakers', '/exports/deposits', '/devices/1/sync-log'];
  const allowed = {
    admin: routes,
    operator: ['/swk', '/devices', '/vendors', '/cards', '/anomalies', '/reports/monthly', '/metrics', '/recommendations',
      '/routes', '/exports/deposits', '/devices/1/sync-log'],
    collector: ['/routes'],
  };
  const login = async (email) => {
    await page.context().clearCookies();
    await page.goto(B + '/login');
    await page.fill('#email', email);
    await page.fill('#password', 'password');
    await page.click('button[type=submit]');
    await page.waitForURL(u => !u.pathname.startsWith('/login'), { timeout: 15000 });
  };
  const status = (p) => page.evaluate(async (u) => (await fetch(u, { redirect: 'manual' })).status, B + p);

  const results = [];
  await page.context().clearCookies();
  await page.goto(B + '/login');
  results.push({ role: 'tamu', route: '/register', expected: 404, got: await status('/register') });
  results.push({ role: 'tamu', route: '/exports/deposits', expected: 'redirect', got: await status('/exports/deposits') });

  for (const role of ['admin', 'operator', 'collector']) {
    await login(`${role}@jelantahsync.test`);
    for (const r of routes) {
      const got = await status(r);
      results.push({ role, route: r, expected: allowed[role].includes(r) ? 200 : 403, got });
    }
    if (role === 'operator') {
      const csv = await page.evaluate(async (u) => (await fetch(u)).text(), B + '/exports/deposits');
      const swks = [...new Set(csv.trim().split('\n').slice(1).map(l => l.split(';')[2]))].sort();
      results.push({ role, route: 'isi /exports/deposits', expected: 'SWK-001..005', got: swks.join(' ') });
    }
  }
  const fail = results.filter(r => r.expected === 'redirect' ? !(r.got === 0 || (r.got >= 300 && r.got < 400))
    : r.expected === 'SWK-001..005' ? r.got !== 'SWK-001 SWK-002 SWK-003 SWK-004 SWK-005' : r.got !== r.expected);
  return { checked: results.length, failed: fail.length, failures: fail, denied: results.filter(r => r.got === 403).length };
}
