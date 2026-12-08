# Lab 8 Manual Test Matrix — security checks

## Where these results come from

| Item | Value |
| --- | --- |
| Tested on | Ubuntu 24.04 VM, 8 December 2026 |
| Browser | Chrome for Testing 159.0.8154.6 (headless shell, driven by Playwright 1.55.1) |
| Server | `npm run build` + `php artisan serve`, PHP 8.2.12, MariaDB 10.4.32, after `migrate:fresh --seed` |
| Scripts | `docs/evidence/lab8/lab8.mjs`, `docs/evidence/lab8/lab7.mjs` |
| Raw output | `docs/evidence/lab8/headless-browser-check.txt` (11 passed), `docs/evidence/lab8/lab7-browser-rerun.txt` (17 passed) |

Bootstrap 5.3.8 was served from a local copy with the same SHA-384 hashes (the VM cannot reach
jsDelivr). Rows 13–18 need a person.

| # | Test | Expected | Actual |
| --- | --- | --- | --- |
| 1 | Open `/`, look at response headers | `nosniff`, `DENY`, `strict-origin-when-cross-origin`, CSP with `frame-ancestors 'none'` | As expected |
| 2 | Session cookie | HttpOnly, SameSite=Lax (Secure only with HTTPS/production) | httpOnly=true, sameSite=Lax, secure=false (HTTP on localhost) |
| 3 | Six wrong passwords for `locked.demo@example.test` | Sixth answer: "Too many login attempts. Please try again in N seconds." | "…try again in 57 seconds." |
| 4 | Then log in as Sam Student from the same browser | Works (lock is per email + IP) | Works |
| 5 | Explorer: register for an open event | Works with the CSP, no blocked scripts | Works |
| 6 | Console: `DELETE /api/v1/registrations/1` without `X-CSRF-TOKEN` | 419 JSON `csrf_token_mismatch` | 419 |
| 7 | Console: GET and DELETE `/api/v1/registrations/1` (Sara's) as Sam with the token | 403, 403 | 403, 403 |
| 8 | Olivia creates an event via the API with `organizer_id: 2, remaining_capacity: 999` | 201, remaining = capacity (10), owner = Olivia | remaining=10 |
| 9 | Open that event, title `<img src=x onerror="window.__xss=1"> XSS test` | Shown as text, no image, script not run | As expected |
| 10 | Same event in the Vue explorer | Shown as text, script not run | As expected |
| 11 | Console during rows 1–10 | No CSP violations or Vue warnings, only deliberate 4xx lines | 3 deliberate lines only |
| 12 | Lab 7 browser flow again on this branch | 17 / 17 | 17 / 17 (first run found the CSP blocking the 403 page; fixed) |
| 13 | `npm audit` on my laptop | Record result in `docs/evidence/lab8/npm-audit-laptop.txt`; fix or justify every high finding | Pass: no high or critical, 5 moderate in test-only packages (see `SECURITY-REVIEW.md`) |
| 14 | Edge DevTools → Network → `/` → Headers | Same headers as row 1 | Pass - nosniff, DENY and CSP headers are there |
| 15 | Edge DevTools → Application → Cookies | `campus-events-portal-session` HttpOnly ✓, SameSite Lax | Pass - HttpOnly ticked, SameSite Lax |
| 16 | Row 3 by hand in Edge | Lock message after the sixth try | Pass - locked on the 6th try |
| 17 | `git status` and `git ls-files` on my laptop | No `.env`, `.sql`, `.sqlite`, log files | Pass - none of these files are tracked |
| 18 | Open `storage/logs/laravel.log` after rows 3–10 | `auth.login_failed`, `auth.login_locked`, `api.forbidden` lines with IDs only, no emails or passwords | Pass - only event names and ids in the log |
