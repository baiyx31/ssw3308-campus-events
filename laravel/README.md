# Campus Events Portal — SSW3308 Lab 5

## What I did

In this lab I added JavaScript to the Lab 4 app. The JavaScript is split into
modules and built with Vite.

The page still works without JavaScript. If JavaScript is turned off, I can
still browse, filter and register, because Laravel does the same work on the server.

The home page still has the About section, Featured Events and the
Event Schedule table from the earlier labs.

## What I used

- PHP 8.2.12 and MariaDB 10.4.32 (XAMPP)
- Composer 2.11.3, Laravel 12
- Node.js and npm (Vite 7 needs Node 20.19 or newer)
- Bootstrap 5.3.8 from the CDN

## How to run

```
git checkout lab5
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

The database user is the same as Lab 4. This lab adds `events.category`
and `registrations.accessibility_needs`.

## What the JavaScript does

- Search, category and "seats" filters change the cards right away and show how many are left.
- Some text boxes show how many characters are left.
- The email box shows a hint when the email looks wrong.
- "In person" shows an extra box for needs. "Online" hides it.
- Choosing an event asks the server how many seats are left (`fetch`).
- If the form fails, the error box gets focus.

## Where things are

- `resources/js/app.js` loads the modules
- `resources/js/modules/event-filter.js` filters the cards
- `resources/js/modules/registration-form.js` counters, hints, extra box, seats
- `resources/js/modules/api.js` the `fetch` code
- `app/Http/Controllers/AvailabilityController.php` sends the seat numbers as JSON
- `manual-test.md` my browser checks

## Tests

```
php artisan test
npm run test:js
npm run build
```

48 PHP tests and 7 JavaScript tests pass.

## Testing errors

I can add `?simulate=slow`, `404`, `422`, `500` or `badjson` to the address
to see what happens when the server is slow or sends something wrong.
This only works on my own computer.

## Problems I had

- When I clicked between events fast, an old answer sometimes came back late.
  I cancel the old request now, so only the newest numbers show.
- At first the JavaScript could only filter the cards the server already sent.
  Now the server sends all cards and only hides the ones that do not match,
  so both ways use the same list.
- I only use `textContent` to put text on the page, never `innerHTML`.
