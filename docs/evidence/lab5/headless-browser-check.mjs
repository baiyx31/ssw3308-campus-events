import { chromium } from 'playwright-core';
const BASE = process.env.BASE ?? 'http://127.0.0.1:8005';
const results = [];
const record = (name, pass, detail = '') => { results.push({ name, pass, detail }); console.log(`${pass ? 'PASS' : 'FAIL'} | ${name} | ${detail}`); };
const browser = await chromium.launch({ args: ['--no-sandbox'] });
console.log('Browser:', browser.version());

async function newPage(opts = {}) {
  const ctx = await browser.newContext(opts);
  // The VM's headless browser cannot reach jsDelivr directly, so serve the exact same
  // Bootstrap 5.3.8 files (downloaded with curl, SRI hashes checked) from disk.
  await ctx.route('https://cdn.jsdelivr.net/**', async (route) => {
    const name = route.request().url().split('/').pop();
    await route.fulfill({ path: `cdn-${name}`, headers: { 'Access-Control-Allow-Origin': '*', 'Content-Type': name.endsWith('.css') ? 'text/css' : 'application/javascript' } });
  });
  const page = await ctx.newPage();
  page.errors = [];
  page.on('pageerror', (e) => page.errors.push('pageerror: ' + e.message));
  page.on('console', (m) => { if (m.type() === 'error') page.errors.push('console: ' + m.text()); });
  return { ctx, page };
}
const statusText = (page) => page.locator('[data-availability-status]').textContent();
const optionValue = (page, title) => page.$eval('#event_id', (s, t) => [...s.options].find((o) => o.text.startsWith(t)).value, title);

// ---------- JavaScript ON ----------
{
  const { ctx, page } = await newPage();
  await page.goto(BASE + '/');
  const total = await page.locator('[data-event-card]').count();
  const bs = await page.$eval('[data-filter-status]', (e) => getComputedStyle(e).position);
  record('Bootstrap CSS loaded with matching SRI', bs === 'absolute', `visually-hidden position=${bs}`);
  record('JS on: module loaded (form enhanced)', (await page.getAttribute('[data-event-filter-form]', 'data-enhanced')) === 'true', `${total} cards`);

  await page.screenshot({ path: 'shot-home-js-on.png', fullPage: true });
  await page.fill('#filter-q', 'hall');
  const shown = await page.locator('[data-event-card]:not([hidden])').count();
  const count = (await page.textContent('[data-result-count]')).trim();
  await page.waitForTimeout(600);
  const live = await page.textContent('[data-filter-status]');
  record('Task 2 live search "hall" updates count + aria-live', count === `Showing ${shown} of ${total} events` && live === count && shown < total, `${count} | live="${live}" | url=${new URL(page.url()).search}`);

  await page.fill('#filter-q', '');
  await page.selectOption('#filter-category', 'Coding');
  await page.selectOption('#filter-availability', 'full');
  const c2 = (await page.textContent('[data-result-count]')).trim();
  const titles2 = await page.$$eval('[data-event-card]:not([hidden])', (els) => els.map((e) => e.dataset.title));
  record('Task 2 category Coding + Full', titles2.includes('Mini Coding Clinic'), `${c2} -> ${titles2.join(', ')}`);

  await page.fill('#filter-q', 'zzz-no-match');
  const emptyVisible = await page.isVisible('[data-empty-message]');
  record('Task 2 boundary: no match shows empty message', emptyVisible && (await page.textContent('[data-result-count]')).includes('0 of'), (await page.textContent('[data-result-count]')).trim());

  // Task 3
  await page.fill('#name', 'Aina');
  record('Task 3 character counter', (await page.textContent('#name-count')).trim() === '96 characters left.', (await page.textContent('#name-count')).trim());
  await page.fill('#email', 'not-an-email');
  await page.locator('#email').blur();
  const hint = (await page.textContent('#email-hint')).trim();
  record('Task 3 immediate hint for invalid email', hint.length > 0, hint);
  const beforeChoice = await page.isVisible('#accessibility_needs');
  await page.check('#mode_in_person');
  const inPerson = await page.isVisible('#accessibility_needs');
  await page.check('#mode_online');
  const online = await page.isVisible('#accessibility_needs');
  const disabledWhenHidden = await page.$eval('#accessibility_needs', (t) => t.disabled);
  record('Task 3 conditional attendance details', !beforeChoice && inPerson && !online && disabledWhenHidden, `before=${beforeChoice} in_person=${inPerson} online=${online} disabledWhenHidden=${disabledWhenHidden}`);
  const required = await page.$eval('#name', (i) => i.required && i.minLength === 2 && i.maxLength === 100);
  record('Task 3 native constraints kept', required);

  // Task 4 success + empty
  await page.selectOption('#event_id', await optionValue(page, 'Tech Hackathon 2026'));
  await page.waitForFunction(() => document.querySelector('[data-availability-status]').dataset.state !== 'loading');
  record('Task 4 success state', /seats left/.test(await statusText(page)), await statusText(page));
  await page.selectOption('#event_id', await optionValue(page, 'Mini Coding Clinic'));
  await page.waitForFunction(() => document.querySelector('[data-availability-status]').dataset.state !== 'loading');
  await page.locator('#register').screenshot({ path: 'shot-form-full-event.png' });
  record('Task 4 empty state (full event)', /full/.test(await statusText(page)), await statusText(page));
  await page.selectOption('#event_id', '');
  record('Task 4 no selection clears status', (await statusText(page)) === '', JSON.stringify(await statusText(page)));
  record('JS on: no console errors', page.errors.length === 0, page.errors.join(' / '));
  await ctx.close();
}

// ---------- Rapid switching (stale data) ----------
{
  const { ctx, page } = await newPage();
  await page.goto(BASE + '/');
  const a = await optionValue(page, 'Tech Hackathon 2026');
  const b = await optionValue(page, 'Sports Day');
  const seen = [];
  let aborted = 0;
  page.on('requestfailed', (r) => { if (r.url().includes('/availability')) aborted += 1; });
  // The first request (event A) is held for 2 s, so it would arrive AFTER event B's reply.
  await page.route('**/availability*', async (route) => {
    if (route.request().url().includes(`/events/${a}/`)) await new Promise((r) => setTimeout(r, 2000));
    try { await route.continue(); } catch { /* request was aborted by the page */ }
  });
  await page.exposeFunction('__note', (t) => seen.push(t));
  await page.evaluate(() => new MutationObserver(() => window.__note(document.querySelector('[data-availability-status]').textContent))
    .observe(document.querySelector('[data-availability-status]'), { childList: true, characterData: true, subtree: true }));
  await page.selectOption('#event_id', a);
  await page.waitForTimeout(100);
  await page.selectOption('#event_id', b);
  await page.waitForTimeout(3000);
  const finalText = await statusText(page);
  const sportsJson = await (await ctx.request.get(`${BASE}/events/${b}/availability`)).json();
  const techJson = await (await ctx.request.get(`${BASE}/events/${a}/availability`)).json();
  const expected = `${sportsJson.remaining} of ${sportsJson.capacity} seats left.`;
  const staleShown = seen.includes(`${techJson.remaining} of ${techJson.capacity} seats left.`);
  record('Acceptance: rapid switch never shows stale availability', finalText === expected && !staleShown, `final="${finalText}" sequence=${JSON.stringify(seen)} abortedRequests=${aborted}`);
  record('Rapid switch: no console errors', page.errors.length === 0, page.errors.join(' / '));
  await ctx.close();
}

// ---------- Failure modes ----------
for (const mode of ['slow', '404', '422', '500', 'badjson']) {
  const { ctx, page } = await newPage();
  await page.goto(`${BASE}/?simulate=${mode}`);
  await page.selectOption('#event_id', await optionValue(page, 'Tech Hackathon 2026'));
  const early = await statusText(page);
  await page.waitForFunction(() => document.querySelector('[data-availability-status]').dataset.state !== 'loading', null, { timeout: 8000 });
  const final = await statusText(page);
  const state = await page.getAttribute('[data-availability-status]', 'data-state');
  const ok = mode === 'slow' ? early === 'Checking seats...' && state === 'success' : state === 'error';
  // The browser itself logs "Failed to load resource: 404/422/500" for any failed fetch; that is
  // not an uncaught script error. Only pageerror (uncaught exception) counts as a failure here.
  record(`Task 5 ${mode}`, ok && page.errors.filter((e) => e.startsWith('pageerror')).length === 0, `first="${early}" final="${final}" state=${state} consoleErrors=${JSON.stringify(page.errors)}`);
  await ctx.close();
}
{
  const { ctx, page } = await newPage();
  await page.goto(BASE + '/');
  await ctx.setOffline(true);
  await page.selectOption('#event_id', await optionValue(page, 'Sports Day'));
  await page.waitForFunction(() => document.querySelector('[data-availability-status]').dataset.state === 'error', null, { timeout: 5000 });
  record('Task 5 offline / network failure', true, await statusText(page));
  record('Offline: no uncaught errors', page.errors.filter((e) => e.startsWith('pageerror')).length === 0, page.errors.join(' / '));
  await ctx.close();
}

// ---------- Error summary focus after failed server validation ----------
{
  const { ctx, page } = await newPage();
  await page.goto(BASE + '/');
  await page.fill('#name', 'Focus Tester');
  await page.fill('#email', 'focus.tester@example.test');
  await page.selectOption('#event_id', await optionValue(page, 'Mini Coding Clinic'));
  await page.check('#mode_online');
  await page.check('#terms');
  await Promise.all([page.waitForNavigation(), page.click('button:has-text("Register")')]);
  const active = await page.evaluate(() => document.activeElement?.id);
  const summary = (await page.textContent('#error-summary').catch(() => '')).replace(/\s+/g, ' ').trim();
  record('Task 3 focus moves to server error summary (full event)', active === 'error-summary', `activeElement=${active} | ${summary}`);
  await ctx.close();
}

// ---------- JavaScript OFF ----------
{
  const { ctx, page } = await newPage({ javaScriptEnabled: false });
  await page.goto(BASE + '/');
  const all = await page.locator('[data-event-card]:visible').count();
  record('JS off: all published events visible', all > 0, `${all} cards; ${(await page.textContent('[data-result-count]')).trim()}`);
  await page.fill('#filter-q', 'hall');
  await page.selectOption('#filter-category', 'Music');
  await Promise.all([page.waitForNavigation(), page.click('button:has-text("Filter")')]);
  const shown = await page.$$eval('[data-event-card]', (els) => els.filter((e) => !e.hidden).map((e) => e.dataset.title));
  record('JS off: server-side filter form works', page.url().includes('category=Music') && shown.length >= 1, `${page.url().replace(BASE, '')} -> ${shown.join(', ')} | ${(await page.textContent('[data-result-count]')).trim()}`);
  await page.goto(BASE + '/');
  const bothSections = (await page.isVisible('#accessibility_needs')) && (await page.isVisible('text=joining link'));
  record('JS off: attendance details still visible', bothSections);
  await page.fill('#name', 'No Script Student');
  await page.fill('#email', `noscript.${Date.now()}@example.test`);
  await page.selectOption('#event_id', { label: 'Sports Day' });
  await page.check('#mode_in_person');
  await page.fill('#accessibility_needs', 'Step-free route please');
  await page.check('#terms');
  await Promise.all([page.waitForNavigation(), page.click('button:has-text("Register")')]);
  record('JS off: registration submits and confirms', page.url().endsWith('/registrations/confirmation') && (await page.isVisible('text=Registration confirmed')), page.url().replace(BASE, ''));
  await ctx.close();
}

await browser.close();
const failed = results.filter((r) => !r.pass).length;
console.log(`\n${results.length - failed} passed, ${failed} failed`);
process.exit(failed ? 1 : 0);
