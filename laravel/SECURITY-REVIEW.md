# Security review — Campus Events Portal (Lab 8)

Scope: the Laravel 12 app in this folder on branch `lab8`, as it runs on my laptop
(XAMPP PHP 8.2.12 + MariaDB 10.4.32) and as it would run on a server following
`deployment-checklist.md`. I reviewed the code from Lab 3 to Lab 7, wrote the tests
in `tests/Feature/SecurityTest.php` and fixed what they found.

## 1. Assets

| Asset | Where | Why it matters |
| --- | --- | --- |
| Student accounts (name, email, password hash, role) | `users` table | Personal data; a stolen session lets someone act as the student |
| Registrations (who attends what, attendance mode, accessibility needs) | `registrations` table | Personal data; accessibility needs can be sensitive |
| Events and seat counts | `events` table | Organizer work; wrong seat counts break the event |
| Session cookie and CSRF token | browser, `storage/framework/sessions` | Whoever has the session is logged in |
| `APP_KEY`, database password | `.env` on the machine only | Encrypt cookies / open the database |
| Logs | `storage/logs/laravel.log` | Can leak data if bodies or emails are logged |

## 2. Entry points

| Entry point | Routes | Who may use it |
| --- | --- | --- |
| Login / logout | `GET /login`, `POST /login`, `POST /logout` | guests / logged-in users |
| Registration (Blade form) | `POST /registrations`, `GET /registrations/confirmation`, `GET /my/registrations` | students |
| Organizer CRUD (Blade) | `/organizer/events…` (index, create, store, show, edit, update, delete, destroy) | the organizer who owns the event |
| Vue explorer API calls | `/api/v1/events…`, `/api/v1/registrations/{id}`, `/api/v1/me…` (12 routes, see README) | public read; students / owners for writes |
| Public pages | `/`, `/events/{id}`, `/events/{id}/availability`, `/explorer` | anyone |
| Database | MySQL port 3306 on `127.0.0.1` | only the Laravel app with account `campus_app` |

## 3. Trust boundaries

```
 Browser (untrusted: HTML, Vue, fetch, cookies can all be changed by the user)
   │  HTTPS in production · session cookie · X-CSRF-TOKEN
 ══╪══════════════════ boundary 1: everything below must re-check everything ══
   │  Laravel: CSRF → auth → can:<policy> → Form Request → Service (transaction)
 ══╪══════════════════ boundary 2: only the app account, only prepared statements ═
   │  MariaDB: foreign keys, UNIQUE(event_id,user_id), UNIQUE(event_id,email), row locks
 ══╪══════════════════ boundary 3: files outside Git (.env, logs, sessions, dumps) ═
```

The Vue explorer is on the browser side of boundary 1. Hiding a button in Vue is only
convenience; every rule is enforced again by Laravel (tested with direct requests).

## 4. Threats ranked by likelihood × impact

Scale 1 (low) – 3 (high). Score = likelihood × impact. High = 6 or 9.

| # | Threat (STRIDE) | Entry point | L | I | Score | Control | Test |
| --- | --- | --- | --- | --- | --- | --- | --- |
| T1 | **ID tampering**: student changes `/api/v1/registrations/{id}` to read or cancel another student's registration (Information disclosure / Tampering) | API | 3 | 3 | **9 High** | `RegistrationPolicy::view/delete` + `can:` middleware, `/me/registrations` filtered by `user_id` | `SecurityTest::test_student_cannot_read_or_cancel_another_students_registration_by_changing_the_id`, `AccessMatrixTest` rows "view A's registration", "cancel A's registration" |
| T2 | **ID tampering**: organizer edits or deletes another organizer's event (Tampering) | Blade CRUD, API | 3 | 3 | **9 High** | `EventPolicy::update/delete/viewRegistrations`, `can:update,event` on every route | `SecurityTest::test_organizer_cannot_change_another_organizers_event_by_changing_the_id`, `AccessMatrixTest` |
| T3 | **Password guessing** on `/login` (Spoofing) | Login | 3 | 3 | **9 High** | `LoginRequest`: 5 failures per email+IP → 60 s lock; `throttle:login` 20/min per IP; same message for unknown email | `test_login_is_locked_after_five_failed_attempts_even_with_the_right_password`, `test_login_route_has_a_per_ip_limit`, `AuthTest::test_wrong_password_and_unknown_email_get_the_same_message` |
| T4 | **CSRF**: another site makes a logged-in student's browser post a registration or delete (Tampering) | All POST/PUT/PATCH/DELETE | 2 | 3 | **6 High** | `ValidateCsrfToken` in the web group and for stateful `/api` (Sanctum), `SameSite=Lax` cookie | `test_post_without_csrf_token_is_rejected_with_419`, `test_api_write_without_csrf_token_is_rejected_with_419_json`, `test_post_with_valid_csrf_token_still_works` |
| T5 | **Stored XSS**: organizer puts `<script>` / `<img onerror>` in a title or description; it runs for every visitor (Tampering / Elevation) | Organizer CRUD → Blade, Vue | 2 | 3 | **6 High** | Blade `{{ }}` only (no `{!! !!}`), Vue text interpolation only (no `v-html`, no `innerHTML`), Content-Security-Policy without `unsafe-inline` | `test_script_in_event_title_is_escaped_in_blade`, `test_source_has_no_v_html_and_no_unescaped_blade_output`, browser check `lab8.mjs` rows 9–10 |
| T6 | **Session hijacking / fixation**: cookie stolen on HTTP or reused after logout (Spoofing) | Session cookie | 2 | 3 | **6 High** | `session()->regenerate()` on login, `invalidate()` + `regenerateToken()` on logout, HttpOnly, Secure in production, HSTS on HTTPS | `test_old_session_cookie_is_useless_after_logout`, `test_session_cookie_is_http_only_same_site_and_secure_when_configured`, `test_session_cookie_defaults_to_secure_in_production` |
| T7 | **Mass assignment**: request body sets `organizer_id`, `remaining_capacity` or `role` (Elevation) | Organizer CRUD, registration | 2 | 3 | **6 High** | Form Requests allowlist fields; `$fillable` excludes `organizer_id`, `remaining_capacity`, `role`; services set them | `test_server_controlled_fields_cannot_be_mass_assigned`, `AuthTest::test_role_cannot_be_set_by_mass_assignment` |
| T8 | **Debug output / secrets leak**: `APP_DEBUG=true` or a committed `.env` shows the DB password and stack traces (Information disclosure) | Any error, Git | 2 | 3 | **6 High** | `ApiError` fixed messages, own error pages, `APP_DEBUG=false` in `deployment-checklist.md`, `.gitignore`, empty placeholders in `.env.example` | `test_with_debug_off_errors_show_no_trace_on_pages_or_api`, `ErrorFormatAndLoggingTest::test_server_errors_hide_the_exception_even_when_debug_is_on`, `test_gitignore_keeps_env_databases_dumps_logs_and_dependencies_out`, `test_env_example_has_placeholders_only`, `test_deployment_checklist_turns_debug_off` |
| T9 | **Overbooking / double registration** by two requests at the same time (Tampering) | Registration | 2 | 2 | 4 Medium | `RegistrationService` transaction with `lockForUpdate()`, `UNIQUE(event_id,user_id)` in MariaDB | `test_database_unique_key_blocks_a_duplicate_even_without_the_service`, `RegistrationApiTest` full/duplicate tests |
| T10 | **Invalid input** (huge strings, wrong types, unknown sort field) causing errors or odd data (Tampering / DoS) | Forms, API query | 2 | 2 | 4 Medium | Form Request types, lengths, ranges, `Rule::in`; `EventIndexRequest` allowlist; unknown parameters → 422 | `test_form_request_rejects_wrong_types_lengths_and_ranges`, `EventApiTest` 422 tests |
| T11 | **API flooding** (scripted requests) (Denial of service) | `/api/v1` | 2 | 2 | 4 Medium | `throttleApi()`: 120 requests/min per user or IP, 429 in the same JSON shape | `test_api_has_a_rate_limit_with_the_same_error_shape` |
| T12 | **Personal data in logs** (emails, bodies, session IDs) (Information disclosure) | Logs | 2 | 2 | 4 Medium | Log only operation, `user_id`, resource IDs, correlation ID | `ErrorFormatAndLoggingTest::test_logs_have_operation_user_and_resource_ids_but_no_secrets_or_bodies` |
| T13 | **Clickjacking** of the registration form inside a frame (Tampering) | Pages | 1 | 2 | 2 Low | `X-Frame-Options: DENY`, CSP `frame-ancestors 'none'` | `test_security_headers_are_sent` |
| T14 | **SQL injection** through search `filter[q]` (Tampering) | API query | 1 | 3 | 3 Low | Eloquent query builder with bound parameters only, no raw SQL with input | `test_sql_characters_in_search_are_treated_as_text`; `grep -rn "DB::raw\|whereRaw\|selectRaw\|orderByRaw" app` finds nothing |

Every High threat (T1–T8) has a control in the code and at least one automated test that fails if
the control is removed. I checked two of them by breaking the code on purpose: without
`$request->session()->invalidate()` the logout test fails ("logout must destroy the old session"),
and the Lab 7 browser check failed when the new CSP blocked Laravel's built-in 403 page (see below).

## 5. Task 2 — input, output and request audit

| Form Request | Fields accepted (everything else ignored) | Type / length / range | Ownership |
| --- | --- | --- | --- |
| `Auth\LoginRequest` | `email`, `password` | email ≤255, string ≤255 | – |
| `StoreRegistrationRequest` | `attendance_mode`, `accessibility_needs`, `terms`, (`event_id` for the Blade form) | `in:in_person,online`, ≤300, accepted, existing published event | student from the session, not from the body |
| `StoreEventRequest` | `title`, `description`, `starts_at`, `venue`, `category`, `capacity`, `status` | 3–150, ≤2000, date, ≤150, `in:` list, 1–5000, `in:` list | organizer from the session (`EventService::create`) |
| `UpdateEventRequest` | same fields, `sometimes` for PATCH | same | `can:update,event` before the request runs |
| `EventIndexRequest` | `filter[q|category|availability]`, `sort`, `page`, `per_page` | ≤100, `in:`, allowlisted sort, ≥1, 1–50 | – |

- Blade: `grep -rn "{!!" resources/views` → nothing. Vue: `grep -rn "v-html\|innerHTML" resources/js` → nothing
  (also checked by a test).
- CSRF: every state change is POST/PUT/PATCH/DELETE in the `web` group or stateful `/api`. The missing-token
  tests use a copy of `ValidateCsrfToken` with the "skip during tests" switch turned off, because Laravel
  normally skips CSRF checks in PHPUnit.

## 6. Task 3 — authentication and authorization hardening

| Control | Where |
| --- | --- |
| Secure cookie in production | `config/session.php` `'secure' => env('SESSION_SECURE_COOKIE', env('APP_ENV') === 'production')`, HttpOnly default, `SameSite=lax` |
| Login throttling | `app/Http/Requests/Auth/LoginRequest.php` (`RateLimiter`, 5 tries, 60 s), `routes/web.php` `throttle:login`, `AppServiceProvider` |
| Session regeneration | `AuthenticatedSessionController::store` → `session()->regenerate()` |
| Logout invalidation | `AuthenticatedSessionController::destroy` → `invalidate()`, `regenerateToken()` |
| Lab 7 access matrix re-run | `tests/Feature/Api/AccessMatrixTest.php`, 95 cases, passed on this branch (`docs/evidence/lab8/access-matrix-rerun.txt`) |
| ID tampering | two `SecurityTest` tests above + browser check row 7 |

## 7. Task 4 — configuration and dependencies

- `.gitignore` (tested): `.env`, `.env.backup`, `.env.production`, `/vendor`, `/node_modules`, `*.log`, `/storage/logs/*`,
  `*.sql`, `*.sql.gz`, `*.dump`, `*.sqlite`, `*.sqlite3`, `*.db`, `/campus_events_test*`, `/auth.json`, `/public/build`.
- `git ls-files` contains no `.env`, database file, dump or log (checked before the commit).
- A Lab 5 commit (`d9cf905`) had added an empty SQLite file `laravel/campus_events_test`. It held no data. It was
  removed in Lab 6 and the ignore rules were added; it still exists in the old Lab 5 history.
- `.env.example`: `APP_KEY=` and `DB_PASSWORD=` empty, other secrets `null`; tested by `test_env_example_has_placeholders_only`.

### Dependency audit

| Command | Date | Result | Action |
| --- | --- | --- | --- |
| `composer audit` (Composer 2.11.3) | 8 Dec 2026 | "No security vulnerability advisories found." (`docs/evidence/lab8/composer-audit.txt`) | none needed |
| `npm audit` | 8 Dec 2026, first machine | Could not run: the registry answered `403 policy_denied` for the audit endpoint on that network (`docs/evidence/lab8/npm-audit.txt`) | To run on my laptop — see below |
| `npm audit` | 8 Dec 2026, my laptop | 5 moderate, 0 high, 0 critical (`docs/evidence/lab8/npm-audit-laptop.txt`) | no high finding, explained below |

All npm packages are build or test tools (`vite`, `laravel-vite-plugin`, `@vitejs/plugin-vue`, `vitest`,
`@vue/test-utils`, `happy-dom`) except `vue`, which is bundled into `public/build`. Only `vue` reaches the
browser. If `npm audit` reports a high finding in a dev-only package, I will run `npm audit fix` (no `--force`),
re-run `npm run test:js` and `npm run build`, and write the justification here if a fix is not available.

On my laptop npm audit found 5 moderate problems and no high or critical ones. They are all in glob, minimatch, editorconfig and js-beautify, which only come in through @vue/test-utils. I only use that package for the Vitest tests, so it is not in public/build and does not run in the browser. npm audit fix --force would change @vue/test-utils to 2.4.11 and npm says this is a breaking change, so I did not run it. I will update the package later when a fixed version comes out.

## 8. Defects found during this review

1. **No login throttling** (found while writing T3). Lab 7 accepted unlimited password guesses. Fixed with
   `LoginRequest` and `throttle:login`.
2. **CSP blocked Laravel's own error pages.** After adding the Content-Security-Policy, the Lab 7 browser check
   failed: opening another organizer's edit page showed the 403 page, and Chrome reported "Applying inline style
   violates the following Content Security Policy directive". Laravel's built-in error pages use inline
   `<style>`. Fixed with our own `resources/views/errors/minimal.blade.php` and 403/419/429/500/503 pages
   (test `test_error_pages_have_no_inline_styles_blocked_by_the_csp`).
3. **Expected 409s were logged as errors with stack traces** (found at the end of Lab 7): fixed with
   `dontReport(RegistrationRejected::class)`.

## 9. Residual risks (not fixed)

- No HTTPS on my laptop (`php artisan serve` is HTTP), so Secure cookies and HSTS are only checked by tests and
  configuration, not in a real browser over TLS.
- No email verification, password reset or multi-factor login.
- The demo password `Demo-Pass-2026` is public in the README; it is only for local coursework and the seeder
  refuses to run in production.
- Accessibility needs are stored in plain text; a real system would need a privacy notice, retention period and
  database encryption at rest.
- `npm audit` on my laptop: 5 moderate problems in test-only packages, not fixed yet (see section 7).
