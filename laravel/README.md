# Campus Events Portal — SSW3308 Lab 3

## What I did

In this lab I moved my Campus Events Portal into a Laravel 12 project.
Now the pages come from routes, controllers and Blade views, not from one
HTML file.

The events are still fake data in a PHP array (`app/Support/EventCatalog.php`).
Nothing is saved yet. Saving to a database is Lab 4.

The home page still has everything from Lab 1 and Lab 2: the About section with
the UPM emblem and link, Featured Events, and the Event Schedule table.

## What I used

- PHP 8.2.12 (from XAMPP)
- Composer 2.11.3
- Laravel 12
- Bootstrap 5.3.8 from the CDN, same as Lab 2
- No database and no Node.js needed for this lab

## How to run

```
git clone https://github.com/baiyx31/ssw3308-campus-events.git
cd ssw3308-campus-events
git checkout lab3
cd laravel
composer install
copy .env.example .env
php artisan key:generate
php artisan serve
```

Then open http://127.0.0.1:8000 in the browser.

## Pages

| Address | What it shows |
| --- | --- |
| `/` | Home page with the three events and the registration form |
| `/events/{id}` | Details of one event |
| `/registrations` (POST) | Checks the registration form |
| `/registrations/confirmation` | Shows what I registered |

## Where things are

- Routes: `routes/web.php`
- Controllers: `app/Http/Controllers/EventController.php`, `RegistrationController.php`
- Views: `resources/views/` (layout, event pages, form, and my own 404 page)
- Form checking: `app/Http/Requests/StoreRegistrationRequest.php`
- Tests: `tests/Feature/EventPageTest.php`, `tests/Feature/EarlierLabContentTest.php`

## Tests

```
php artisan test
php artisan route:list --except-vendor
```

All 15 tests pass. The tests do not need a database.

## Things I checked by hand

- `/events/999` shows my friendly 404 page, not a blank page.
- Sending the form empty shows red errors, and nothing goes to the confirmation page.
- A wrong email shows an error and keeps what I typed.
- Typing `<script>alert(1)</script>` as the name just shows the text. It does not run.
- Opening `/registrations/confirmation` directly sends me back to the home page.

## Problems I had

- At first I did not know where Laravel checks the form. I learned that a
  Form Request checks it before the controller runs, so bad data never gets in.
- If I opened the confirmation page directly, it tried to show a registration
  that never happened. I made the controller send me back home in that case.
