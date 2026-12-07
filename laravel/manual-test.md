# Lab 5 Manual Test Matrix — Client-side Scripting

## Where these results come from

| Item | Value |
| --- | --- |
| Tested on | Ubuntu 24.04 VM, 2 December 2026 |
| Browser | Chromium 159.0.8154.6 (headless shell, driven by Playwright 1.65.2) |
| Server | `php artisan serve` on PHP 8.2.12, `APP_ENV=local`, MySQL 8.4.11, fresh `migrate:fresh --seed` |
| Script | `docs/evidence/lab5/headless-browser-check.mjs` |
| Raw output | `docs/evidence/lab5/headless-browser-check.txt` (27 passed, 0 failed) |

The "Actual" column only contains what that run really showed. Rows 24–27 need a
person at a normal desktop browser, so I tested them myself on my Windows laptop
(Microsoft Edge, DevTools open, Windows Narrator) on 7 December 2026, with the
project running locally on XAMPP PHP 8.2.12 and MariaDB 10.4.32.

Note: the VM's browser could not reach the jsDelivr CDN, so for this run the same
Bootstrap 5.3.8 files were served from a local copy whose SHA-384 hashes match the
`integrity` attributes in `layouts/app.blade.php`.

Failure simulations: with `APP_ENV=local`, open the home page with
`?simulate=slow`, `?simulate=404`, `?simulate=422`, `?simulate=500` or
`?simulate=badjson`, then choose an event. The switch is ignored in every other
environment (feature test `test_failure_simulation_is_disabled_outside_local`).

## Results

| # | Area | Steps | Expected | Actual (VM, headless Chromium) |
| --- | --- | --- | --- | --- |
| 1 | Module loads | Open `/` | Script runs, no console error | Form marked enhanced; 0 console errors |
| 2 | Task 2 search | Type `hall` in Search | Cards filter instantly, count and polite live region update, URL updates | "Showing 1 of 7 events", live region said the same, URL `?q=hall` |
| 3 | Task 2 category + seats | Category `Coding`, Seats `Full` | Only full Coding events | Mini Coding Clinic only, "Showing 1 of 7 events" |
| 4 | Task 2 boundary | Search `zzz-no-match` | Empty message shown | "No events match these filters (0 of 7)." visible |
| 5 | Task 3 counter | Type `Aina` in Full name | Remaining characters shown | "96 characters left." |
| 6 | Task 3 hint | Type `not-an-email` in Email, leave field | Immediate hint | Browser message "Please include an '@' in the email address…" shown under the field |
| 7 | Task 3 conditional section | Choose In person, then Online | Needs box only for In person; hidden box is disabled so it is not sent | Hidden before choice, shown for In person, hidden + disabled for Online |
| 8 | Task 3 native constraints | Inspect Full name | `required`, `minlength=2`, `maxlength=100` kept | Present |
| 9 | Task 3 error summary focus | Submit a valid form for the full event (Mini Coding Clinic) | Server rejects it, focus lands on the error summary | `document.activeElement` = `error-summary`, text "Sorry, this event is full." |
| 10 | Task 4 success | Choose Tech Hackathon 2026 | "Checking seats..." then seats | "38 of 40 seats left." |
| 11 | Task 4 empty | Choose Mini Coding Clinic | Full message | "This event is full. No seats left." |
| 12 | Task 4 reset | Choose "Choose an event..." | Status cleared | Empty status |
| 13 | Acceptance: stale data | Choose Tech Hackathon (reply held 2 s), then Sports Day after 0.1 s | Only Sports Day seats ever shown; old request cancelled | Status sequence: "Checking seats...", "Checking seats...", "199 of 200 seats left."; 1 request aborted; Tech Hackathon numbers never shown |
| 14 | Task 5 slow | `/?simulate=slow`, choose an event | Loading text during the 3 s wait, then seats | "Checking seats..." then "38 of 40 seats left." |
| 15 | Task 5 404 | `/?simulate=404` | Friendly error, no uncaught error | "Event not found."; only the browser's own "Failed to load resource: 404" line, no uncaught error |
| 16 | Task 5 422 | `/?simulate=422` | Friendly error | "Registration is closed for this event."; no uncaught error |
| 17 | Task 5 500 | `/?simulate=500` | Friendly error | "Server error."; no uncaught error |
| 18 | Task 5 invalid JSON | `/?simulate=badjson` | Friendly error | "The server sent a reply we could not read. Please try again."; 0 console errors |
| 19 | Task 5 offline | Go offline, choose Sports Day | Friendly network error | "Network problem. Please check your connection."; no uncaught error |
| 20 | JS off: browse | Disable JavaScript, open `/` | All events visible | 7 of 7 cards visible, "Showing 7 of 7 events" |
| 21 | JS off: filter | Search `hall`, Category `Music`, click Filter | Page reloads with server-side filter | URL `/?q=hall&category=Music&availability=`, only Campus Music Festival, "Showing 1 of 7 events" |
| 22 | JS off: form | Fill the form (In person + needs), Register | Saved, confirmation page | Redirected to `/registrations/confirmation`, "Registration confirmed" |
| 23 | JS off: details | Look at the form | Both attendance notes visible | Both visible |
| 24 | Keyboard only | Tab through filter and form, use Space/Enter | Visible focus, everything reachable | Laptop (Edge): focus ring visible on every control; search, selects, Clear, radios, checkbox and Register all reachable and usable with Tab/Space/Enter |
| 25 | Screen reader | NVDA/Narrator reads the live count and seat status | Announced politely | Laptop (Narrator): read the updated event count after typing `hall` and the seat status after choosing an event, without interrupting |
| 26 | Chrome DevTools "Slow 4G" throttling | Choose events quickly | Loading text, no stale result | Laptop (Edge, Slow 4G): "Checking seats..." shown while waiting; after switching events quickly, only the last chosen event's seats were shown |
| 27 | Windows Chrome/Edge console | Open DevTools Console during rows 1–23 | No uncaught error | Laptop (Edge): no red errors during normal use; only the expected "Failed to load resource" lines for the 404/422/500 simulations |

## Automated checks that support this matrix

- `php artisan test` — 42 passed (includes JSON endpoint 200/404/422, simulation disabled
  outside local, server-side filter, no inline `on…=` handlers in rendered pages, no
  `innerHTML` / `onclick` / extra globals in `resources/js`, escaped event titles).
- `npm run test:js` — 7 passed (pure filter rule, messages, `fetchAvailability` with
  HTTP errors and invalid JSON).
- `npm run build` — Vite 7.3.8 build succeeded.
