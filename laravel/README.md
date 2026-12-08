# Campus Events Portal — SSW3308 Lab 7

## What I did

In this lab I split the Laravel code into layers, added a JSON API under
`/api/v1`, and added login with two roles: student and organizer.

- Students can register only themselves and see only their own registrations.
- Organizers can change only their own events.
- Every API error has the same JSON shape and a `correlation_id`.
- The Vue explorer from Lab 6 now uses `/api/v1`.

The only old thing I changed on purpose: you now need to log in as a student
to register. Everything else from Labs 3 to 6 still works, and the home page
still has About, Featured Events and the Event Schedule table.

## What I used

- PHP 8.2.12 and MariaDB 10.4.32 (XAMPP)
- Composer 2.11.3, Laravel 12, Laravel Sanctum (for the session login of the API)
- Node.js and npm, Vue 3, Vite 7
- Bootstrap 5.3.8 from the CDN

## How to run

```
git checkout lab7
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

Use http://127.0.0.1:8000 (not localhost), otherwise the login does not work for the API.

## Demo accounts

These are fake accounts for my own computer only. The password for all of them
is `Demo-Pass-2026`. The seeder will not run if `APP_ENV=production`.

| Account | Role |
| --- | --- |
| `olivia.organizer@example.test` | organizer (owns Tech Hackathon 2026, Campus Music Festival, Sports Day) |
| `omar.organizer@example.test` | organizer (owns Mini Coding Clinic and some others) |
| `sara.student@example.test` | student |
| `sam.student@example.test` | student |

## Layers

```
route (+ login check and policy)
  → Form Request (checks the input)
  → Controller (only reads the request and sends the answer)
  → Service (all the rules: seats, duplicates, transactions)
  → Model and database
  ← API Resource (JSON) or Blade page
```

- Services: `app/Services/RegistrationService.php`, `EventService.php`
- Policies: `app/Policies/EventPolicy.php`, `RegistrationPolicy.php`
- JSON shape: `app/Http/Resources/`
- API controllers: `app/Http/Controllers/Api/V1/`
- Routes: `routes/api.php`
- Login: `app/Http/Controllers/Auth/AuthenticatedSessionController.php`

## API

| Request | Who can use it |
| --- | --- |
| `GET /api/v1/events`, `GET /api/v1/events/{id}` | anyone |
| `POST`, `PATCH`, `DELETE /api/v1/events/...` | the organizer who owns the event |
| `GET /api/v1/events/{id}/registrations` | the organizer who owns the event |
| `POST /api/v1/events/{id}/registrations` | a logged-in student |
| `GET /api/v1/me`, `/me/events`, `/me/registrations` | the logged-in user |
| `GET`, `DELETE /api/v1/registrations/{id}` | the student who made it (the event owner can also view it) |

The list can use `filter[q]`, `filter[category]`, `filter[availability]`, `sort`,
`page` and `per_page`. Anything else, like `sort=password`, gives 422.
Dates are in ISO 8601.

An error looks like this:

```json
{ "message": "You are not allowed to do this.", "status": 403, "code": "forbidden", "correlation_id": "..." }
```

The log only has the operation, user id, resource id and correlation id.
No passwords, emails or tokens.

## Access matrix

Checked by `tests/Feature/Api/AccessMatrixTest.php`. Student A already registered for the owner's event.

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

## Tests

```
php artisan test
npm run test:js
```

170 PHP tests pass, and 7 JavaScript tests and 14 Vue tests pass.

## Problems I had

- A logged-in student could still send someone else's email in the form.
  Now the name and email always come from the account.
- Every "event is full" answer was written to the log as an error. It is a
  normal answer, so I stopped logging it as an error.
