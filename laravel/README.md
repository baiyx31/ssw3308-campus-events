# Campus Events Portal — SSW3308 Lab 8

## What I did

In this lab I did a security review of the whole portal (Blade pages, the Vue
explorer, the `/api/v1` API and the database) and fixed what I found.

- My threat model and what I checked: [`SECURITY-REVIEW.md`](SECURITY-REVIEW.md)
- Security tests: `tests/Feature/SecurityTest.php`
- What to do before putting it on a real server: [`deployment-checklist.md`](deployment-checklist.md)

Everything from Labs 3 to 7 still works. The home page still has About,
Featured Events and the Event Schedule table.

## What I changed

- Login is locked for 60 seconds after 5 wrong passwords for the same email.
- The API allows 120 requests per minute, then it answers 429.
- Every page sends security headers: `X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy`, `Permissions-Policy` and a Content-Security-Policy.
- I made my own error pages, because Laravel's own ones were blocked by the CSP.
- The session cookie is Secure in production.
- Trusted proxies and hosts are read from `.env`.
- `.env.example` has empty placeholders for all the new settings.

## What I used

- PHP 8.2.12 and MariaDB 10.4.32 (XAMPP)
- Composer 2.11.3, Laravel 12, Laravel Sanctum
- Node.js and npm, Vue 3, Vite 7
- Bootstrap 5.3.8 from the CDN

No new package in this lab.

## How to run

```
git checkout lab8
cd laravel
composer install
npm install
copy .env.example .env
php artisan key:generate
```

Put my database password in `.env`, then:

```
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Use http://127.0.0.1:8000. Use `npm run build`, not `npm run dev`,
otherwise the Content-Security-Policy is not sent.

## Demo accounts

Fake accounts for my own computer only. The password for all of them is
`Demo-Pass-2026`. The seeder will not run if `APP_ENV=production`.

| Account | Role |
| --- | --- |
| `olivia.organizer@example.test` | organizer |
| `omar.organizer@example.test` | organizer |
| `sara.student@example.test` | student |
| `sam.student@example.test` | student |

## Tests

```
php artisan test
npm run test:js
```

193 PHP tests pass (23 of them are the new security tests), and the
JavaScript and Vue tests pass.

`composer audit` and `npm audit` results are in `docs/evidence/lab8/`
and section 7 of `SECURITY-REVIEW.md`.

## Access matrix (same as Lab 7, tested again)

| Action | Guest | Student A | Student B | Owner organizer | Other organizer |
| --- | --- | --- | --- | --- | --- |
| `GET /api/v1/events` | 200 | 200 | 200 | 200 | 200 |
| `GET /api/v1/events/{published}` | 200 | 200 | 200 | 200 | 200 |
| `GET /api/v1/events/{draft}` | 404 | 404 | 404 | 200 | 404 |
| `POST /api/v1/events` | 401 | 403 | 403 | 201 | 201 |
| `PATCH /api/v1/events/{event}` | 401 | 403 | 403 | 200 | 403 |
| `DELETE /api/v1/events/{event}` | 401 | 403 | 403 | 204 | 403 |
| `GET /api/v1/events/{event}/registrations` | 401 | 403 | 403 | 200 | 403 |
| `POST /api/v1/events/{event}/registrations` | 401 | 409 (already) | 201 | 403 | 403 |
| `POST /api/v1/events/{draft}/registrations` | 401 | 404 | 404 | 403 | 404 |
| `GET /api/v1/me/registrations` | 401 | 200 (own only) | 200 (own only) | 403 | 403 |
| `GET /api/v1/registrations/{A's}` | 401 | 200 | 403 | 200 | 403 |
| `DELETE /api/v1/registrations/{A's}` | 401 | 204 | 403 | 403 | 403 |
| `GET /api/v1/me` | 401 | 200 | 200 | 200 | 200 |
| Web `GET /organizer/events` (own only) | → login | 403 | 403 | 200 | 200 |
| Web `GET /organizer/events/{event}/edit` | → login | 403 | 403 | 200 | 403 |
| Web `PUT /organizer/events/{event}` | → login | 403 | 403 | 302 saved | 403 |
| Web `DELETE /organizer/events/{event}` | → login | 403 | 403 | 302 deleted | 403 |
| Web `POST /registrations` | → login | 302 | 302 | 403 | 403 |
| Web `GET /my/registrations` | → login | 200 | 200 | 403 | 403 |

## Problems I had

- Lab 7 had no limit on wrong passwords. I added login throttling.
- After I added the CSP, Laravel's error pages broke because they use inline
  styles. I made my own error pages.
- Normal 409 answers were written to the log with a stack trace. I stopped that.
