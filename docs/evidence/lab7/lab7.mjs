import { launch, newPage, makeReporter, BASE } from './common.mjs';
const r = makeReporter();
const PASSWORD = 'Demo-Pass-2026'; // fictional demo account from DatabaseSeeder (local only)
const deliberate = (m) => /status of (401|403|409|422)/.test(m);
const browser = await launch();
try {
  const { page, consoleProblems, context } = await newPage(browser, { viewport: { width: 1280, height: 900 } });

  // --- guest
  await page.goto(BASE + '/explorer');
  await page.waitForSelector('[data-card]');
  await page.locator('[data-action="select"]').first().click();
  r.check('Guest: explorer loads from /api/v1 and shows a login link instead of the form',
    await page.locator('[data-login-required]').isVisible() && await page.locator('#reg-terms').count() === 0);
  const me = await page.evaluate(async () => { const res = await fetch('/api/v1/me', { headers: { Accept: 'application/json' } }); return { status: res.status, body: await res.json(), cid: res.headers.get('x-correlation-id') }; });
  r.check('Guest: GET /api/v1/me -> 401 JSON with code and correlation_id', me.status === 401 && me.body.code === 'unauthenticated' && me.body.correlation_id === me.cid, JSON.stringify(me.body));
  const badSort = await page.evaluate(async () => { const res = await fetch('/api/v1/events?sort=password', { headers: { Accept: 'application/json' } }); return { status: res.status, body: await res.json() }; });
  r.check('Unsupported sort -> 422', badSort.status === 422 && !!badSort.body.errors.sort, badSort.body.errors?.sort?.[0]);

  // --- login failure: same message for wrong password and unknown email
  await page.goto(BASE + '/login');
  await page.fill('#email', 'sara.student@example.test'); await page.fill('#password', 'wrong-password');
  await page.click('main button[type=submit]');
  await page.waitForSelector('#email-error');
  const msg1 = (await page.locator('#email-error').innerText()).trim();
  await page.fill('#email', 'nobody@example.test'); await page.fill('#password', 'wrong-password');
  await page.click('main button[type=submit]');
  await page.waitForSelector('#email-error');
  const msg2 = (await page.locator('#email-error').innerText()).trim();
  r.check('Login error text is the same for wrong password and unknown email', msg1 === msg2 && msg1 === 'These credentials do not match our records.', msg1);

  // --- student login, session cookie changes
  const cookieBefore = (await context.cookies()).find((c) => c.name.endsWith('session'))?.value;
  await page.fill('#email', 'sara.student@example.test'); await page.fill('#password', PASSWORD);
  await page.click('main button[type=submit]');
  await page.waitForURL(BASE + '/');
  const cookieAfter = (await context.cookies()).find((c) => c.name.endsWith('session'))?.value;
  r.check('Student login works and the session cookie value changes', !!cookieBefore && !!cookieAfter && cookieBefore !== cookieAfter
    && (await page.locator('nav').innerText()).includes('Log out (Sara Student)'));
  r.check('Blade form shows "Registering as" with no name/email inputs',
    await page.locator('[data-registering-as]').isVisible() && await page.locator('#register input[name="email"]').count() === 0);

  // --- explorer as student
  await page.goto(BASE + '/explorer?availability=open');
  await page.waitForSelector('[data-card]');
  await page.locator('[data-action="select"]').first().click();
  const title = (await page.locator('#registration-heading').innerText()).replace('Register: ', '');
  await page.click('form[novalidate]:not([role]) button[type=submit]');
  await page.waitForSelector('[data-summary]');
  r.check('Empty submit -> server 422 for terms, summary focused',
    await page.evaluate(() => document.activeElement?.hasAttribute('data-summary')) && await page.locator('#reg-terms-error').isVisible());
  const before = await page.locator('[data-panel-seats]').innerText();
  await page.check('#reg-terms');
  await page.click('form[novalidate]:not([role]) button[type=submit]');
  await page.waitForSelector('[data-success]');
  const after = await page.locator('[data-panel-seats]').innerText();
  r.check('Student registers through POST /api/v1/events/{id}/registrations, seats drop without reload', before !== after, `${title}: ${before} -> ${after}`);
  await page.check('#reg-terms');
  await page.click('form[novalidate]:not([role]) button[type=submit]');
  await page.waitForFunction(() => document.querySelector('[data-summary]')?.textContent.includes('already registered'), null, { timeout: 10000 });
  r.check('Same event again -> 409 "already registered" shown', true);

  await page.goto(BASE + '/my/registrations');
  r.check('/my/registrations lists the new registration', (await page.locator('main').innerText()).includes(title));

  const tamper = await page.evaluate(async () => {
    const token = document.querySelector('[name=_token]')?.value;
    const view = await fetch('/api/v1/registrations/1', { headers: { Accept: 'application/json' } });
    const del = await fetch('/api/v1/registrations/1', { method: 'DELETE', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token } });
    const create = await fetch('/api/v1/events', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: '{}' });
    return [view.status, del.status, create.status];
  });
  r.check("Student: another person's registration GET/DELETE -> 403, create event -> 403", tamper.join() === '403,403,403', tamper.join());

  // --- logout
  await page.click('nav button:has-text("Log out")');
  await page.waitForURL(BASE + '/');
  const me2 = await page.evaluate(async () => (await fetch('/api/v1/me', { headers: { Accept: 'application/json' } })).status);
  r.check('After logout /api/v1/me -> 401', me2 === 401);

  // --- organizer
  await page.goto(BASE + '/login');
  await page.fill('#email', 'olivia.organizer@example.test'); await page.fill('#password', PASSWORD);
  await page.click('main button[type=submit]');
  await page.waitForURL(BASE + '/organizer/events');
  const dash = await page.locator('main').innerText();
  r.check('Organizer lands on own events only', !dash.includes('Mini Coding Clinic') && dash.includes('Tech Hackathon 2026'));
  const omarEventId = await page.evaluate(async () => {
    const body = await (await fetch('/api/v1/events?per_page=50', { headers: { Accept: 'application/json' } })).json();
    for (const e of body.data) {
      const d = await (await fetch(`/api/v1/events/${e.id}`, { headers: { Accept: 'application/json' } })).json();
      if (d.data.organizer?.name === 'Omar Organizer') return e.id;
    }
    return null;
  });
  const res = await page.goto(`${BASE}/organizer/events/${omarEventId}/edit`);
  r.check("Organizer opening another organizer's edit page -> 403", res.status() === 403, `event ${omarEventId}`);
  await page.goto(BASE + '/organizer/events');
  const patch = await page.evaluate(async (id) => {
    const token = document.querySelector('[name=_token]').value;
    const res = await fetch(`/api/v1/events/${id}`, { method: 'PATCH', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ title: 'Hacked' }) });
    return { status: res.status, body: await res.json() };
  }, omarEventId);
  r.check("Organizer PATCH on another organizer's event via API -> 403 JSON", patch.status === 403 && patch.body.code === 'forbidden', JSON.stringify(patch.body));
  await page.goto(BASE + '/explorer');
  await page.waitForSelector('[data-card]');
  await page.locator('[data-action="select"]').first().click();
  r.check('Organizer in explorer sees "cannot register" note, no form', await page.locator('[data-organizer-note]').isVisible() && await page.locator('#reg-terms').count() === 0);

  const unexpected = consoleProblems.filter((m) => !deliberate(m));
  r.check('No Vue warnings / unexpected console errors', unexpected.length === 0, unexpected.join(' || ') || `${consoleProblems.length} deliberate 4xx lines only`);
  // Earlier labs kept on the home page (Lab 1 About, Lab 2 schedule)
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
