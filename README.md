# Campus Event Portal: Lab 4 (CRUD)

A Laravel 12 app for campus events. It builds on the Lab 3 campus event portal and adds an **Organizer** area that stores events in MySQL. Organizers can create, list, view, edit and delete events, and they can register attendees with a capacity limit.

## What it does

### Public pages (from Lab 3)

| URL                   | What you see                                                                                        |
| --------------------- | --------------------------------------------------------------------------------------------------- |
| `/`                   | Home page with the featured events, schedule, previous events and the "Register your interest" form |
| `/events/{id}`        | Details page for one featured event (only numeric IDs, otherwise 404)                               |
| `POST /registrations` | Validates the interest form and shows a confirmation page                                           |

These pages read from fixed lists in code (`app/Support/EventCatalog.php` and `PreviousEventCatalog.php`), not from the database.

### Organizer area (new in Lab 4)

All routes are under `/organizer` and are set up with `Route::resource`.

| Action            | Method and URL                                                        | Notes                                                                                                   |
| ----------------- | --------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| List              | `GET /organizer/events`                                               | Search by title (`?q=`) and filter by status (`?status=`). 10 per page, and page links keep the filters |
| Create            | `GET /organizer/events/create`, `POST /organizer/events`              | A new event must start in the future                                                                    |
| Show              | `GET /organizer/events/{event}`                                       | Event details, the list of registrations and a form to register an attendee                             |
| Edit              | `GET /organizer/events/{event}/edit`, `PUT /organizer/events/{event}` | Capacity can't be set below the seats already taken                                                     |
| Delete            | `DELETE /organizer/events/{event}`                                    | Asks for confirmation in a modal. The event's registrations are deleted with it                         |
| Register attendee | `POST /organizer/events/{event}/registrations`                        | Name, email and attendance mode (In person / Online)                                                    |

Event status is one of `draft`, `published`, `cancelled` or `completed`.

## Registration rules

Attendee registration goes through `app/Services/RegistrationService.php`. It runs inside a database transaction:

1. It locks the event row, so two people can't take the last seat at the same time.
2. It rejects the registration if the event isn't `published`, is full, or already has that email.
3. It adds one to `seats_taken`, then creates the registration.

If either step fails, both are rolled back. A unique index on `(event_id, email)` in the database is a second guard against duplicates. Rejected registrations show an error message on the event page.

`seats_taken` can't be set from a form (it isn't in the model's `$fillable`). Only this service changes it.

## Database

| Table           | Main columns                                                                      |
| --------------- | --------------------------------------------------------------------------------- |
| `events`        | `title`, `description`, `starts_at`, `venue`, `capacity`, `seats_taken`, `status` |
| `registrations` | `event_id` (foreign key, cascade delete), `name`, `email`, `attendance_mode`      |

The migrations are in `database/migrations/`. The `attendance_mode` column is added by a separate migration and defaults to `in_person`.

`EventSeeder` creates:

- the three Lab 3 events
- 4 published, 3 draft, 2 cancelled and 2 completed events
- one event named "Full Workshop Demo" that is exactly full
- random registrations that never exceed capacity

## Setup

You need PHP 8.2+, Composer, Node.js and MySQL.

1. Install the dependencies:
    ```bash
    composer install
    npm install
    ```
2. Copy `.env.example` to `.env` and run `php artisan key:generate`.
3. Create the database and user in MySQL (logged in as root):
    ```sql
    CREATE DATABASE campus_event_laravel;
    CREATE USER 'campus_event'@'localhost' IDENTIFIED BY 'your_password';
    GRANT ALL PRIVILEGES ON campus_event_laravel.* TO 'campus_event'@'localhost';
    FLUSH PRIVILEGES;
    ```
4. Put the same password in `.env`:
    ```env
    DB_CONNECTION=mysql
    DB_DATABASE=campus_event_laravel
    DB_USERNAME=campus_event
    DB_PASSWORD=your_password
    ```
5. Create the tables and the sample data:
    ```bash
    php artisan migrate --seed
    ```
6. Start the app and open http://127.0.0.1:8000:
    ```bash
    php artisan serve
    ```

The pages use Bootstrap 5.3 from a CDN and `public/css/custom.css`, so you don't need to run Vite to view them.

## Tests

```bash
php artisan test
```

The tests use an in-memory SQLite database (set in `phpunit.xml`), so they don't touch your MySQL data.

| File                              | What it covers                                                                                                                                                               |
| --------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `tests/Feature/EventPageTest.php` | Public pages, 404s, the interest form and its attendance mode validation                                                                                                     |
| `tests/Feature/EventCrudTest.php` | Organizer list, show, create, update and delete. Also seat counting, duplicate and full-event rejection, transaction rollback, and the database unique index and foreign key |

## Project layout

```
app/
  Exceptions/RegistrationRejected.php      error thrown when a registration is refused
  Http/Controllers/
    EventController.php                    public home and details pages
    RegistrationController.php             public interest form
    Organizer/EventController.php          organizer CRUD
    Organizer/EventRegistrationController.php
  Http/Requests/                           form validation (SaveEvent, RegisterAttendee, StoreRegistration)
  Models/Event.php, Registration.php
  Services/RegistrationService.php         seat-safe registration
  Support/EventCatalog.php                 fixed Lab 3 event lists
database/
  migrations/, seeders/, factories/
resources/views/
  layouts/app.blade.php                    shared navbar and footer
  events/                                  public pages
  events/organizer/                        organizer pages, form, flash message and delete modal
routes/web.php
tests/Feature/
```
