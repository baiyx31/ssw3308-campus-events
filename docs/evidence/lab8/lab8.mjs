import { launch, newPage, makeReporter, BASE } from './common.mjs';
const r = makeReporter();
const PASSWORD = 'Demo-Pass-2026'; // fictional demo account from DatabaseSeeder (local only)
const deliberate = (m) => /status of (401|403|409|419|422|429)/.test(m);
const XSS_TITLE = '<img src=x onerror="window.__xss=1"> XSS test';
const browser = await launch();
try {
  const { page, consoleProblems, context } = await newPage(browser, { viewport: { width: 1280, height: 900 } });

  // --- headers
  const res = await page.goto(BASE + '/');
  const h = res.headers();
  r.check('Security headers on pages (nosniff, DENY, Referrer-Policy, CSP)',
    h['x-content-type-options'] === 'nosniff' && h['x-frame-options'] === 'DENY'
    && h['referrer-policy'] === 'strict-origin-when-cross-origin' && (h['content-security-policy'] || '').includes("frame-ancestors 'none'"));
  const c = (await context.cookies()).find((x) => x.name.endsWith('-session'));
  r.check('Session cookie is HttpOnly and SameSite=Lax (Secure only in production/HTTPS)', c?.httpOnly && c?.sameSite === 'Lax', `httpOnly=${c?.httpOnly} sameSite=${c?.sameSite} secure=${c?.secure}`);

  // --- login throttling, with an account name that does not exist
  await page.goto(BASE + '/login');
  let lastMsg = '';
  for (let i = 0; i < 6; i++) {
    await page.fill('#email', 'locked.demo@example.test');
    await page.fill('#password', 'wrong-' + i);
    await page.click('main button[type=submit]');
    await page.waitForSelector('#email-error');
    lastMsg = (await page.locator('#email-error').innerText()).trim();
  }
  r.check('6th failed login for one email is locked (throttling)', lastMsg.startsWith('Too many login attempts'), lastMsg);

  // --- student: CSP does not break the Vue explorer
  await page.fill('#email', 'sam.student@example.test'); await page.fill('#password', PASSWORD);
  await page.click('main button[type=submit]');
  await page.waitForURL(BASE + '/');
  r.check('Other account from the same browser can still log in', (await page.locator('nav').innerText()).includes('Log out (Sam Student)'));
  await page.goto(BASE + '/explorer?availability=open');
  await page.waitForSelector('[data-card]');
  await page.locator('[data-action="select"]').first().click();
  await page.check('#reg-terms');
  await page.click('form[novalidate]:not([role]) button[type=submit]');
  await page.waitForSelector('[data-success]');
  r.check('Explorer still works with the Content-Security-Policy (register as student)', true);

  const csrf = await page.evaluate(async () => {
    const res = await fetch('/api/v1/registrations/1', { method: 'DELETE', headers: { Accept: 'application/json' } });
    return { status: res.status, body: await res.json() };
  });
  r.check('API DELETE without the CSRF token -> 419 JSON', csrf.status === 419 && csrf.body.code === 'csrf_token_mismatch', JSON.stringify(csrf.body));
  const tamper = await page.evaluate(async () => {
    const token = document.querySelector('meta[name=csrf-token]')?.content || document.querySelector('[name=_token]')?.value;
    const view = await fetch('/api/v1/registrations/1', { headers: { Accept: 'application/json' } });
    const del = await fetch('/api/v1/registrations/1', { method: 'DELETE', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token } });
    return [view.status, del.status];
  });
  r.check("ID tampering: another student's registration 1 GET/DELETE -> 403", tamper.join() === '403,403', tamper.join());
  await page.click('nav button:has-text("Log out")');
  await page.waitForURL(BASE + '/');

  // --- organizer: script in a title is shown as text
  await page.goto(BASE + '/login');
  await page.fill('#email', 'olivia.organizer@example.test'); await page.fill('#password', PASSWORD);
  await page.click('main button[type=submit]');
  await page.waitForURL(BASE + '/organizer/events');
  const created = await page.evaluate(async (title) => {
    const token = document.querySelector('[name=_token]').value;
    const res = await fetch('/api/v1/events', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
      body: JSON.stringify({ title, description: 'Escaping check', starts_at: '2027-02-01 10:00:00', venue: 'Student Centre', category: 'Coding', capacity: 10, status: 'published', organizer_id: 2, remaining_capacity: 999 }) });
    return { status: res.status, body: await res.json() };
  }, XSS_TITLE);
  r.check('Organizer creates event; organizer_id / remaining_capacity in the body are ignored',
    created.status === 201 && created.body.data.remaining === 10, `remaining=${created.body.data?.remaining}`);
  await page.goto(`${BASE}/events/${created.body.data.id}`);
  const shown = await page.locator('h1').innerText();
  r.check('Blade page shows the <img onerror> title as text, script not run',
    shown.includes('<img src=x') && await page.evaluate(() => window.__xss === undefined) && await page.locator('h1 img').count() === 0, shown);
  await page.goto(BASE + '/explorer');
  await page.fill('#explorer-search, input[type=search]', 'XSS test').catch(() => {});
  await page.waitForTimeout(800);
  const explorerText = await page.locator('main').innerText();
  r.check('Vue explorer shows the same title as text, script not run',
    explorerText.includes('<img src=x') && await page.evaluate(() => window.__xss === undefined) && await page.locator('[data-card] img').count() === 0);

  const unexpected = consoleProblems.filter((m) => !deliberate(m));
  r.check('No CSP violations, Vue warnings or unexpected console errors', unexpected.length === 0, unexpected.join(' || ') || `${consoleProblems.length} deliberate 4xx lines only`);
  // Earlier labs kept on the home page (Lab 1 About, Lab 2 schedule), emblem must load under the CSP
  const home = await newPage(browser, { viewport: { width: 1280, height: 900 } });
  await home.page.goto(BASE + '/');
  r.check('Home: About h2, UPM link and jump link', await home.page.locator('#about h2', { hasText: 'About' }).count() === 1 && await home.page.locator('#about a[href="https://www.upm.edu.my"]').count() === 1 && await home.page.locator('#about a[href="#featured"]').count() === 1);
  const emblemOk = await home.page.locator('#about img').evaluate((img) => img.complete && img.naturalWidth > 0 && img.alt.length > 0);
  r.check('Home: UPM emblem loads with alt text', emblemOk);
  r.check('Home: Featured Events h2 and schedule table', await home.page.locator('#featured h2', { hasText: 'Featured Events' }).count() === 1 && await home.page.locator('#schedule .table-responsive table').count() === 1);
  r.check('Home: Lab 2b event text and venue', (await home.page.locator('#schedule').innerText()).includes('Computer Centre Lab'));
  await home.page.setViewportSize({ width: 360, height: 800 });
  const homeOverflow = await home.page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
  r.check('Home: 360px no horizontal page scrolling', homeOverflow <= 0, `overflow ${homeOverflow}px`);
  r.check('Home: no console errors', home.consoleProblems.length === 0, home.consoleProblems.join(' || '));
} finally {
  await browser.close();
}
process.exit(r.summary() ? 0 : 1);
