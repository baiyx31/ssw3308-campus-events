# Lab 7 Manual Test Matrix — API, login and access rules

## Where these results come from

| Item | Value |
| --- | --- |
| Tested on | Ubuntu 24.04 VM, 8 December 2026 |
| Browser | Chrome for Testing 159.0.8154.6 (headless shell, driven by Playwright 1.55.1) |
| Server | `php artisan serve`, PHP 8.2.12, MariaDB 10.4.32, after `migrate:fresh --seed` |
| Script | `docs/evidence/lab7/lab7.mjs` |
| Raw output | `docs/evidence/lab7/headless-browser-check.txt` (17 passed, 0 failed) |

Bootstrap 5.3.8 was served from a local copy with the same SHA-384 hashes (the VM cannot reach
jsDelivr). Demo accounts are the fictional ones from `README.md`. Rows 18–21 need a person.

| # | Test | Expected | Actual |
| --- | --- | --- | --- |
| 1 | Guest opens `/explorer`, selects an event | Cards from `/api/v1/events`; login link instead of the form | Login link, no form |
| 2 | Guest `GET /api/v1/me` | 401 JSON `{message, status, code, correlation_id}`, header has the same ID | 401 `unauthenticated`, IDs match |
| 3 | `GET /api/v1/events?sort=password` | 422 with `errors.sort` | 422 "Unsupported sort field…" |
| 4 | Login with wrong password, then with an unknown email | Same message both times | "These credentials do not match our records." twice |
| 5 | Login as Sara Student | Redirect to home, session cookie value changes, nav "Log out (Sara Student)" | As expected |
| 6 | Home page registration form | "Registering as Sara Student", no name/email inputs | As expected |
| 7 | Explorer: submit empty form | 422 for terms, summary gets focus | As expected |
| 8 | Tick terms, submit | 201, seats drop without reload | "49 seats left." → "48 seats left." (Language Night) |
| 9 | Submit again for the same event | 409 "You are already registered for this event." | Shown in summary |
| 10 | `/my/registrations` | New registration listed | Listed |
| 11 | From the console: GET and DELETE `/api/v1/registrations/1` (someone else's), POST `/api/v1/events` | 403, 403, 403 | 403, 403, 403 |
| 12 | Log out, then `GET /api/v1/me` | 401 | 401 |
| 13 | Login as Olivia Organizer | Lands on "Manage events" with only her events | Mini Coding Clinic (Omar's) not shown |
| 14 | Olivia opens `/organizer/events/{Omar's event}/edit` | 403 page | 403 (event 6) |
| 15 | Olivia sends PATCH to Omar's event from the console | 403 JSON `forbidden` | 403 `forbidden` |
| 16 | Olivia in the explorer | "Organizer accounts cannot register" note, no form | As expected |
| 17 | Console during rows 1–16 | No Vue warnings, only the deliberate 401/403/409/422 lines | 10 deliberate lines only |
| 18 | Real keyboard: log in, use nav "Log out" button, explorer form | Visible focus on every control | Pass - focus outline on every step |
| 19 | Windows Narrator on the login error | Error is read out | Pass - Narrator read the login error |
| 20 | Edge DevTools → Network: response headers of any page | `X-Correlation-ID` present | Pass - X-Correlation-ID is in the response headers |
| 21 | `storage/logs/laravel.log` after rows 1–16 on my laptop | Only ids and operation names, no emails or passwords | Pass - only ids and operation names in the log |
