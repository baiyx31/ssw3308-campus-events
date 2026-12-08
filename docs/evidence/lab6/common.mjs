import { createRequire } from 'module';
const require = createRequire(import.meta.url);
const { chromium } = require('/opt/hatch/skills/spaces/ts-runtime/dist/node_modules/playwright-core');
import fs from 'fs';
const BS = process.env.HOME + '/workspace/tools/bs538/';
export const BASE = 'http://127.0.0.1:8000';
export async function launch() {
  const browser = await chromium.launch({ executablePath: process.env.HOME + '/.cache/ms-playwright/chromium_headless_shell-1255/chrome-headless-shell-linux64/chrome-headless-shell', args: ['--no-proxy-server'] });
  return browser;
}
export async function newPage(browser, opts = {}) {
  const context = await browser.newContext(opts);
  await context.route('https://cdn.jsdelivr.net/**', (route) => {
    const url = route.request().url();
    const file = url.endsWith('.css') ? 'bootstrap.min.css' : 'bootstrap.bundle.min.js';
    route.fulfill({ status: 200, contentType: file.endsWith('.css') ? 'text/css' : 'application/javascript', body: fs.readFileSync(BS + file), headers: { 'access-control-allow-origin': '*' } });
  });
  const page = await context.newPage();
  const consoleProblems = [];
  page.on('console', (m) => { if (['error', 'warning'].includes(m.type())) consoleProblems.push(`${m.type()}: ${m.text()}`); });
  page.on('pageerror', (e) => consoleProblems.push('pageerror: ' + e.message));
  return { context, page, consoleProblems };
}
export function makeReporter() {
  const rows = [];
  return {
    rows,
    check(name, ok, detail = '') { rows.push({ name, ok: !!ok, detail }); console.log(`${ok ? 'PASS' : 'FAIL'} | ${name}${detail ? ' | ' + detail : ''}`); },
    summary() { const p = rows.filter((r) => r.ok).length; console.log(`\nRESULT ${p}/${rows.length} passed`); return p === rows.length; },
  };
}
