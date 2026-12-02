# Campus Events Portal — SSW3308 Lab 4

## What I did

In this lab the events and registrations are saved in a MySQL database.
Organizers can create, view, edit and delete events at `/organizer/events`.
When a student registers, the app saves the registration and takes one seat
at the same time, so an event can never have more people than seats.

The home page still has the About section, Featured Events and the
Event Schedule table from the earlier labs.

## What I used

- PHP 8.2.12 and MariaDB 10.4.32 (both from XAMPP)
- Composer 2.11.3
- Laravel 12
- Bootstrap 5.3.8 from the CDN

## Database user

I made my own database user that can only use the `campus_events` database
(run once as root):

```sql
CREATE DATABASE campus_events CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'campus_app'@'localhost' IDENTIFIED BY 'choose-a-local-password';
CREATE USER 'campus_app'@'127.0.0.1' IDENTIFIED BY 'choose-a-local-password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
  ON campus_events.* TO 'campus_app'@'localhost', 'campus_app'@'127.0.0.1';
```

The real password is only in my `.env` file. `.env` is not uploaded to GitHub.

## How to run

```
git checkout lab4
cd laravel
composer install
copy .env.example .env
php artisan key:generate
```

Put my database password in `.env` (`DB_PASSWORD=`), then:

```
php artisan migrate:fresh --seed
php artisan serve
```

The seed makes 12 fake events in different states, some registrations,
and one event that is already full.

## Tables

- `events`: title, description, date, venue, capacity, seats left, status
- `registrations`: event, name, email, attendance mode
- `registrations.event_id` is a foreign key to `events`. If an event is deleted,
  its registrations are deleted too, so there are no orphan rows.
- The same email cannot register for the same event twice (unique key).

## Where things are

- Migrations: `database/migrations/`
- Models: `app/Models/Event.php`, `app/Models/Registration.php`
- Fake data: `database/factories/`, `database/seeders/DatabaseSeeder.php`
- Organizer pages: `app/Http/Controllers/EventController.php`, `resources/views/organizer/events/`
- Registration with the seat check: `app/Services/RegistrationService.php`
- The public pages moved to `PortalController`. They work the same as Lab 3.

## Tests

```
php artisan test
```

All 34 tests pass. The tests use their own fake data, not my real database.

## Things I checked by hand

- Creating an event with an empty title shows errors.
- Edit and delete work. Delete asks me to confirm first.
- An event with 3 seats takes 3 people. The 4th person is told it is full.
- The same email cannot register twice.
- In SQL, inserting a duplicate or a registration for an event that does not
  exist is refused by MySQL.

## Problems I had

- Two people could take the last seat at the same time. I put the seat check
  and the insert in one transaction and lock the event row first.
- I was not sure the transaction really rolls back. One test makes the second
  step fail on purpose and checks that nothing was saved.
