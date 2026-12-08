# Campus Events Portal — SSW3308 Lab 6

## What I did

In this lab I added a Vue 3 page called Event Explorer at `/explorer`.
Vue is mounted once on `#event-explorer` in a Blade page. It gets the events
from Laravel as JSON and can register for an event without reloading the page.

The old Blade pages from Labs 3 to 5 still work. The home page still has the
About section, Featured Events and the Event Schedule table.

## What I used

- PHP 8.2.12 and MariaDB 10.4.32 (XAMPP)
- Composer 2.11.3, Laravel 12
- Node.js and npm
- Vue 3, Vite 7, Vitest for the component tests
- Bootstrap 5.3.8 from the CDN

## How to run

```
git checkout lab6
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

Open http://127.0.0.1:8000/explorer

## Component tree

```
explorer.blade.php
└── #event-explorer
    └── EventExplorer          keeps the events, filters and the selected event
        ├── FilterPanel        search, category, seats → emits apply
        ├── EventCard (x n)    one event, :key="event.id" → emits select, register
        └── RegistrationPanel  the form → emits registered
```

Data goes down as props. Changes go up as emits. Only `EventExplorer`
changes the data. The children never change their props.

## JSON

| Request | Answer |
| --- | --- |
| `GET /explorer/api/events?q=&category=&availability=&page=` | 200 with the events and page info, 422 if a filter is wrong |
| `POST /explorer/api/registrations` (with CSRF token) | 201 when it works, 422 with errors for each field, 419 without the token |

The server still decides if a registration is OK. Vue only shows the result.

## Where things are

- `resources/js/vue/EventExplorer.vue`
- `resources/js/vue/components/EventCard.vue`, `FilterPanel.vue`, `RegistrationPanel.vue`
- `resources/js/vue/services/events-api.js` all the `fetch` code
- `resources/views/explorer.blade.php`
- `app/Http/Controllers/ExplorerApiController.php`
- Tests: `tests/js/vue/explorer.test.js`, `tests/Feature/ExplorerTest.php`
- My manual checks: `manual-test-lab6.md`

## Tests

```
php artisan test
npm run test:js
npm run build
```

55 PHP tests, 7 JavaScript tests and 12 Vue tests pass.

## Things I checked

- The filters are saved in the address, so refresh and the Back button keep them.
- Loading, no results, error and Retry all show a message.
- Empty form shows an error under each field.
- I used only the keyboard, zoomed to 200 %, and tried Windows Narrator.
- No red errors or Vue warnings in the console.

## Problems I had

- One filter test passed and then failed later. The fake data sometimes gave two
  events the same venue, so my search found two. I fixed the test data.
