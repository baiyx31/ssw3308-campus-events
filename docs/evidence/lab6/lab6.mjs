import { launch, newPage, makeReporter, BASE } from './common.mjs';
const r = makeReporter();
const browser = await launch();
try {
  const { page, consoleProblems } = await newPage(browser, { viewport: { width: 1280, height: 900 } });
  await page.goto(BASE + '/explorer');
  await page.waitForSelector('[data-card]');
  const cards = await page.locator('[data-card]').count();
  r.check('T1 Vue mounts on #event-explorer and renders cards from JSON', cards > 0, `${cards} cards`);
  r.check('T1 only one Vue app root', await page.locator('#event-explorer').count() === 1 && await page.locator('#event-explorer[data-v-app]').count() === 1);
  r.check('T3 count text', /Showing \d+ of \d+ events/.test(await page.locator('[data-count]').innerText()), await page.locator('[data-count]').innerText());

  await page.selectOption('#explorer-category', 'Coding');
  await page.waitForFunction(() => location.search.includes('category=Coding'));
  await page.waitForSelector('[data-card], [data-empty]');
  const codingCount = await page.locator('[data-card]').count();
  r.check('T3 category filter writes URL', page.url().includes('category=Coding'), page.url());
  await page.reload();
  await page.waitForSelector('[data-card], [data-empty]');
  r.check('T3 reload keeps filter (select value + same results)', await page.inputValue('#explorer-category') === 'Coding' && await page.locator('[data-card]').count() === codingCount);
  await page.goBack();
  await page.waitForFunction(() => !location.search.includes('category'));
  await page.waitForSelector('[data-card]');
  r.check('T3 browser back restores previous (no) filter', await page.inputValue('#explorer-category') === '', page.url());

  await page.fill('#explorer-q', 'zzzz-no-match');
  await page.waitForSelector('[data-empty]');
  r.check('T3 empty state', await page.locator('[data-empty]').isVisible());
  await page.click('text=Clear');
  await page.waitForSelector('[data-card]');

  let failOnce = true;
  await page.route('**/explorer/api/events**', (route) => {
    if (failOnce) { failOnce = false; return route.fulfill({ status: 500, contentType: 'application/json', body: '{"message":"Server error."}' }); }
    return route.continue();
  });
  await page.selectOption('#explorer-availability', 'open');
  await page.waitForSelector('[data-error]');
  r.check('T3 API failure shows error + Retry', (await page.locator('[data-error]').innerText()).includes('Server error'));
  await page.click('[data-action="retry"]');
  await page.waitForSelector('[data-card]');
  r.check('T3 Retry loads events', await page.locator('[data-card]').count() > 0);
  await page.unroute('**/explorer/api/events**');

  // keyboard: Tab to first Select button and press Enter
  await page.locator('[data-action="select"]').first().focus();
  await page.keyboard.press('Enter');
  r.check('T5 keyboard Enter selects card (aria-pressed=true)', await page.locator('[data-action="select"]').first().getAttribute('aria-pressed') === 'true');
  const title = await page.locator('#registration-heading').innerText();
  r.check('T2 select event reaches the panel', title.startsWith('Register: '), title);

  const seatsBefore = await page.locator('[data-panel-seats]').innerText();
  await page.click('form[novalidate]:not([role]) button[type=submit]');
  await page.waitForSelector('[data-summary]');
  const focused = await page.evaluate(() => document.activeElement?.hasAttribute('data-summary'));
  r.check('T4 422 summary shown and focused', focused, await page.locator('[data-summary] p').innerText());
  r.check('T4 422 field error mapped to email', await page.locator('#reg-email-error').isVisible() && await page.getAttribute('#reg-email', 'aria-invalid') === 'true');

  const stamp = Date.now();
  await page.fill('#reg-name', 'Test Student');
  await page.fill('#reg-email', `student${stamp}@example.com`);
  await page.check('#reg-terms');
  const navs = []; page.on('framenavigated', (f) => { if (f === page.mainFrame()) navs.push(f.url()); });
  await page.click('form[novalidate]:not([role]) button[type=submit]');
  await page.waitForSelector('[data-success]');
  const seatsAfter = await page.locator('[data-panel-seats]').innerText();
  r.check('T4 success message + capacity updated without reload', navs.length === 0 && seatsBefore !== seatsAfter, `${seatsBefore} -> ${seatsAfter}`);

  // Missing CSRF token -> 419 in the real app
  const status419 = await page.evaluate(async () => (await fetch('/explorer/api/registrations', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: '{}' })).status);
  r.check('T4 POST without CSRF token rejected (419)', status419 === 419, String(status419));

  // 200% zoom approximation: 640 CSS px wide viewport
  await page.setViewportSize({ width: 640, height: 900 });
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
  r.check('T5 640px (≈200% zoom) no horizontal scrolling', overflow <= 0, `overflow ${overflow}px`);
  r.check('T5 no Vue warnings / console errors', consoleProblems.filter((m) => !m.includes('status of 500') && !m.includes('status of 422') && !m.includes('status of 419')).length === 0, consoleProblems.join(' || '));

  const nojs = await newPage(browser, { javaScriptEnabled: false });
  await nojs.page.goto(BASE + '/explorer');
  r.check('Fallback with JavaScript off links to the standard list', await nojs.page.locator('text=Use the standard event list').isVisible());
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
