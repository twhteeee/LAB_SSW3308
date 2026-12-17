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

| Account | Role |
| --- | --- |
| `organizer1@example.com` | Organizer, owns every seeded event |
| `organizer2@example.com` | Organizer, owns nothing |
| `studenta@example.com`, `studentb@example.com` | Students |

## Lab 7 completion evidence

| Task | Where | Successful case | Boundary, invalid or unauthorized case |
| --- | --- | --- | --- |
| 1. Domain service | `app/Services/RegistrationService.php`, `register()`: transaction, row lock, capacity and duplicate rules. Injected into the three `EventRegistrationController` classes | `EventCrudTest::test_registration_takes_a_seat` | `test_full_event_rejects_new_registrations`, `test_registration_is_rolled_back_when_the_second_operation_fails` |
| 2. Versioned API | `routes/api.php`, `Api/V1/EventController`, `Resources/V1/EventResource`, `ListEventsRequest` (allowlists) | `V1EventApiTest::test_list_is_paginated_with_iso_dates`, `test_filter_and_sort_are_applied` | `test_unsupported_sort_field_is_rejected`, `test_unsupported_filter_is_rejected` (422) |
| 3. Authentication | `Auth/LoginController` (session login, Sanctum for the API), `resources/views/auth/login.blade.php` | `AuthenticationTest::test_login_succeeds_and_regenerates_the_session`, `test_logout_ends_the_session` | `test_error_does_not_reveal_whether_the_email_exists` |
| 4. Authorization | `EventPolicy`, `RegistrationPolicy`; `auth` and `can:` middleware in `routes/api.php` and `routes/web.php`; migrations adding `users.role`, `events.user_id`, `registrations.user_id` | Owner opens and edits their own event | `OrganizerAccessTest`: guest goes to login, student and non-owner get 403. `EventApiTest::test_student_cannot_register_as_someone_else` |
| 5. Failures and logging | `ApiExceptionRenderer`, `AssignCorrelationId`, both registered in `bootstrap/app.php` | `LoggingTest::test_registration_log_has_operation_user_resource_and_correlation_id` | `V1EventApiTest::test_errors_keep_the_callers_correlation_id`, `LoggingTest::test_login_logs_contain_no_credentials` |
| 6. Access matrix | `tests/Feature/Api/AccessMatrixTest.php`: 10 actions for each of 5 actors | Owner updates their own event: 200 | Student B opens student A's registration: 403 |

## Error format

```json
{ "message": "This event is full.", "code": "event_full", "correlation_id": "9b3f4464-..." }
```

| Status | Meaning |
| --- | --- |
| 401 | Not logged in |
| 403 | Logged in, but not allowed |
| 404 | Not found. Also used for drafts, so their existence stays hidden |
| 409 | Conflicts with the current state: `event_full`, `already_registered`, `event_not_open` |
| 422 | Invalid input. Adds an `errors` object keyed by field |

The Lab 6 Explorer endpoint, `POST /api/events/{event}/registrations`, still returns 422 for a full event or
a duplicate, because its form shows those messages next to the fields.

---

# Campus Event Portal: Lab 6 (Client-Side Framework: Vue 3)

Lab 6 adds an **Event Explorer** at `/explorer`, built as one Vue 3 application. Lab 5's
progressive-enhancement pages still work unchanged (see the Lab 5 section below).

## Setup and checks

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm run build        # Vite: bundles resources/js/vue/main.js (and Lab 5's app.js)
npm test             # Vitest: component tests in tests/js/
php artisan test     # PHPUnit: API tests in tests/Feature/EventApiTest.php
php artisan serve    # open http://127.0.0.1:8000/explorer
```

## Component tree

```
explorer.blade.php                 Blade: <div id="event-explorer" data-api-base data-csrf-token>
└── main.js                        createApp(EventExplorer, { apiBase, csrfToken }).mount('#event-explorer')
    └── EventExplorer.vue          STATE OWNER: filters, events, meta, loading/error,
        │                          selectedId, registeringId, form errors, messages
        ├── FilterPanel.vue        props: filters, categories, disabled
        │                          emits: update:filters, reset
        ├── EventCard.vue  (×n)    v-for ... :key="event.id"  (database ID)
        │                          props: event (EventItem), selected
        │                          emits: select(id), register(id)
        └── RegistrationPanel.vue  :key="registeringEvent.id"
                                   props: event, attendanceModes, errors, message, successMessage, submitting
                                   emits: submit(payload), close
```

Data flows down as props; changes flow up as emitted events. Only `EventExplorer` changes state
and calls the API (through `services/events-api.js`). Children never mutate props.

## Where each task is done

| Task                 | Evidence                                                                                                                                                                                                                                                                                                                                                       |
| -------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1. Mount one Vue app | `vite.config.js` (`@vitejs/plugin-vue`, input `resources/js/vue/main.js`); `resources/js/vue/main.js` mounts on `#event-explorer`; `resources/views/explorer.blade.php` passes only `data-api-base` and `data-csrf-token`; route `explorer` in `routes/web.php`. Test: `EventApiTest::test_explorer_page_contains_the_mount_point`                             |
| 2. Component tree    | `EventExplorer.vue` (state owner), `components/EventCard.vue` (typed `event` prop with validator, emits `select`/`register`), `components/FilterPanel.vue`, `components/RegistrationPanel.vue`; `:key="event.id"`                                                                                                                                              |
| 3. Load and filter   | `EventExplorer.vue`: `ref`/`reactive`/`computed`, `onMounted` → `load()`; `readUrl()`/`writeUrl()` + `popstate` keep filters in the query string; loading, empty, error + Retry states. API: `Api\EventController::index` (`GET /api/events`, paginated 6 per page, `EventResource`)                                                                           |
| 4. Registration      | `RegistrationPanel.vue` (`v-model` fields, hints on blur, field errors, focused `role="alert"` summary); `services/events-api.js` `register()` sends `X-CSRF-TOKEN`; `Api\EventRegistrationController::store` → `StoreEventRegistrationRequest` (422) → `RegistrationService::register`; returns the updated event so the card's seats update without a reload |
| 5. Verify            | `tests/js/EventExplorer.test.js` (Vitest, fails on any Vue warning or console error); `tests/Feature/EventApiTest.php`; keyboard and 200% zoom checks in `manual-test.md` (Lab 6 section)                                                                                                                                                                      |

## Success and boundary cases

| Task | Successful case                                                                                                     | Boundary / invalid / unauthorized case                                                                                                                                                 |
| ---- | ------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1    | `GET /explorer` returns 200 and contains `id="event-explorer"`                                                      | JavaScript disabled: the `<noscript>` link sends the user to `/events/browse`                                                                                                          |
| 2    | Clicking **Details** emits `select(id)`; the card gets `aria-pressed="true"` and the details panel shows that event | Full event: the card's **Register** button is disabled, so `register` cannot be emitted                                                                                                |
| 3    | `?category=Technology&availability=available` is restored on reload and sent to the API                             | API returns 500 or the network fails: error message plus **Retry**; an unknown category (`?category=Hacking`) is ignored by the server                                                 |
| 4    | Valid POST returns 201; the card changes from "5 seats left" to "4 seats left" with no page reload                  | Duplicate email, empty fields → 422, each key marks its field; full event → 422 `event` key shown in the summary; missing CSRF token → 419 "Your session expired"; unknown event → 404 |
| 5    | All Vitest and PHPUnit tests pass                                                                                   | Tests cover API failure + Retry and 422; any `console.warn`/`console.error` fails the test                                                                                             |
