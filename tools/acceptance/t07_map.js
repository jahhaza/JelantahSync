// T-07 Performa peta — jalankan lewat MCP Playwright (filename=tools/acceptance/t07_map.js). Target: 48 marker <= 2 detik.
async (page) => {
  const B = globalThis.process?.env?.JS_BASE_URL ?? 'http://127.0.0.1:8001';
  await page.context().clearCookies();
  await page.goto(B + '/login');
  await page.fill('#email', 'admin@jelantahsync.test');
  await page.fill('#password', 'password');
  await page.click('button[type=submit]');
  await page.waitForURL(u => !u.pathname.startsWith('/login'), { timeout: 15000 });
  const runs = [];
  for (let i = 0; i < 3; i++) {
    const t0 = Date.now();
    await page.goto(B + '/dashboard', { waitUntil: 'domcontentloaded' });
    const dom = Date.now() - t0;
    await page.waitForFunction(() => document.querySelectorAll('.leaflet-marker-icon, .leaflet-interactive').length >= 48, null, { timeout: 15000 });
    runs.push({ dom_ms: dom, markers_ms: Date.now() - t0, markers: await page.evaluate(() => document.querySelectorAll('.leaflet-marker-icon, .leaflet-interactive').length) });
  }
  return runs;
}
