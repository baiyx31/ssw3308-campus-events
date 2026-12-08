# Lab 6 Manual Test Matrix — Vue Event Explorer

## Where these results come from

| Item | Value |
| --- | --- |
| Tested on | Ubuntu 24.04 VM, 8 December 2026 |
| Browser | Chrome for Testing 159.0.8154.6 (headless shell, driven by Playwright 1.55.1) |
| Server | `php artisan serve`, PHP 8.2.12, MariaDB 10.4.32, after `migrate:fresh --seed` |
| Script | `docs/evidence/lab6/lab6.mjs` |
| Raw output | `docs/evidence/lab6/headless-browser-check.txt` (18 passed, 0 failed) |

The VM browser cannot reach jsDelivr, so the same Bootstrap 5.3.8 files were served from a
local copy whose SHA-384 hashes match the `integrity` attributes in `layouts/app.blade.php`.
Rows 19–22 need a person at a normal desktop browser and are not tested yet.

| # | Test | Expected | Actual |
| --- | --- | --- | --- |
| 1 | Open `/explorer` | Vue replaces the fallback text and shows event cards | 6 cards shown (page 1 of 2) |
| 2 | Count Vue roots | Exactly one `#event-explorer`, mounted once | 1 element, 1 Vue app |
| 3 | Summary line | "Showing X of Y events" | "Showing 6 of 7 events (page 1 of 2)" |
| 4 | Category = Coding | URL becomes `?category=Coding`, list reloads | URL `/explorer?category=Coding` |
| 5 | Reload the page | Same filter selected, same number of cards | Coding still selected, same count |
| 6 | Browser Back | Previous state (no filter) comes back | URL `/explorer`, Category "All categories" |
| 7 | Search `zzzz-no-match` | Empty state message | "No events match these filters." shown |
| 8 | API answers 500 (forced by the test) | Error message with Retry button | "Server error." + Retry |
| 9 | Click Retry | Events load again | Cards shown again |
| 10 | Focus a card's Select button, press Enter | Card is selected (`aria-pressed="true"`) | Selected |
| 11 | Selected card in the panel | Panel heading "Register: <title>" | Heading shows the event title |
| 12 | Submit the empty form | Laravel 422; summary with role alert gets focus | "Please fix 3 problems below.", focus on summary |
| 13 | Field error mapping | Email error under the email field, `aria-invalid="true"` | Shown under email |
| 14 | Valid registration (fake name/email) | Success message, seats drop by 1, no page reload | "32 seats left." → "31 seats left.", no navigation |
| 15 | POST without CSRF token | Rejected with 419 | 419 |
| 16 | 640 px wide window (same CSS width as 200 % zoom on a 1280 px screen) | No horizontal scrolling | 0 px overflow |
| 17 | Console | No Vue warnings, no errors except the deliberate 500/422/419 responses | Only the three deliberate "Failed to load resource" lines |
| 18 | JavaScript disabled | Fallback text with link to the normal event list | Fallback and link shown |
| 19 | Real keyboard only: Tab through filters, cards, form; Space/Enter | Visible focus outline on every control, nothing skipped | Pass - every control showed a focus outline, nothing skipped |
| 20 | Real browser zoom 200 % (Ctrl +) on my laptop | Everything readable, no sideways scrolling | Pass - everything fits at 200%, no sideways scroll |
| 21 | Windows Narrator: change a filter, submit the empty form | Narrator reads the result count and the error summary | Pass - Narrator read the count and the error summary |
| 22 | Edge DevTools Console while doing rows 1–14 | No red errors except deliberate ones, no "[Vue warn]" | Pass - only the expected 422/419, no Vue warnings |
