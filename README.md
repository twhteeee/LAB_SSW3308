# Campus Event Portal: Lab 7 (Server-Side Framework: Laravel)

Lab 7 adds a versioned JSON API at `/api/v1`, login and logout, student and organizer roles,
consistent JSON errors, and correlation IDs in responses and logs. The Lab 6 notes follow below.

## Lab 7 setup and checks

```bash
composer install && npm install
php artisan migrate --seed
npm run build
vendor/bin/pint --test   # formatter
php artisan test         # PHPUnit
npm test                 # Vitest
php artisan serve        # http://127.0.0.1:8000/login
```

Seeded accounts, all with the password `password`:

| Account                                        | Role                               |
| ---------------------------------------------- | ---------------------------------- |
| `organizer1@example.com`                       | Organizer, owns every seeded event |
| `organizer2@example.com`                       | Organizer, owns nothing            |
| `studenta@example.com`, `studentb@example.com` | Students                           |

## Lab 7 completion evidence

| Task                    | Where                                                                                                                                                                                 | Successful case                                                                                       | Boundary, invalid or unauthorized case                                                                                                  |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| 1. Domain service       | `app/Services/RegistrationService.php`, `register()`: transaction, row lock, capacity and duplicate rules. Injected into the three `EventRegistrationController` classes              | `EventCrudTest::test_registration_takes_a_seat`                                                       | `test_full_event_rejects_new_registrations`, `test_registration_is_rolled_back_when_the_second_operation_fails`                         |
| 2. Versioned API        | `routes/api.php`, `Api/V1/EventController`, `Resources/V1/EventResource`, `ListEventsRequest` (allowlists)                                                                            | `V1EventApiTest::test_list_is_paginated_with_iso_dates`, `test_filter_and_sort_are_applied`           | `test_unsupported_sort_field_is_rejected`, `test_unsupported_filter_is_rejected` (422)                                                  |
| 3. Authentication       | `Auth/LoginController` (session login, Sanctum for the API), `resources/views/auth/login.blade.php`                                                                                   | `AuthenticationTest::test_login_succeeds_and_regenerates_the_session`, `test_logout_ends_the_session` | `test_error_does_not_reveal_whether_the_email_exists`                                                                                   |
| 4. Authorization        | `EventPolicy`, `RegistrationPolicy`; `auth` and `can:` middleware in `routes/api.php` and `routes/web.php`; migrations adding `users.role`, `events.user_id`, `registrations.user_id` | Owner opens and edits their own event                                                                 | `OrganizerAccessTest`: guest goes to login, student and non-owner get 403. `EventApiTest::test_student_cannot_register_as_someone_else` |
| 5. Failures and logging | `ApiExceptionRenderer`, `AssignCorrelationId`, both registered in `bootstrap/app.php`                                                                                                 | `LoggingTest::test_registration_log_has_operation_user_resource_and_correlation_id`                   | `V1EventApiTest::test_errors_keep_the_callers_correlation_id`, `LoggingTest::test_login_logs_contain_no_credentials`                    |
| 6. Access matrix        | `tests/Feature/Api/AccessMatrixTest.php`: 10 actions for each of 5 actors                                                                                                             | Owner updates their own event: 200                                                                    | Student B opens student A's registration: 403                                                                                           |

## Error format

```json
{
    "message": "This event is full.",
    "code": "event_full",
    "correlation_id": "9b3f4464-..."
}
```

| Status | Meaning                                                                                |
| ------ | -------------------------------------------------------------------------------------- |
| 401    | Not logged in                                                                          |
| 403    | Logged in, but not allowed                                                             |
| 404    | Not found. Also used for drafts, so their existence stays hidden                       |
| 409    | Conflicts with the current state: `event_full`, `already_registered`, `event_not_open` |
| 422    | Invalid input. Adds an `errors` object keyed by field                                  |

The Lab 6 Explorer endpoint, `POST /api/events/{event}/registrations`, still returns 422 for a full event or
a duplicate, because its form shows those messages next to the fields.
