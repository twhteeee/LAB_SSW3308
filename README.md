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

| Task | Evidence |
|---|---|
| 1. Mount one Vue app | `vite.config.js` (`@vitejs/plugin-vue`, input `resources/js/vue/main.js`); `resources/js/vue/main.js` mounts on `#event-explorer`; `resources/views/explorer.blade.php` passes only `data-api-base` and `data-csrf-token`; route `explorer` in `routes/web.php`. Test: `EventApiTest::test_explorer_page_contains_the_mount_point` |
| 2. Component tree | `EventExplorer.vue` (state owner), `components/EventCard.vue` (typed `event` prop with validator, emits `select`/`register`), `components/FilterPanel.vue`, `components/RegistrationPanel.vue`; `:key="event.id"` |
| 3. Load and filter | `EventExplorer.vue`: `ref`/`reactive`/`computed`, `onMounted` → `load()`; `readUrl()`/`writeUrl()` + `popstate` keep filters in the query string; loading, empty, error + Retry states. API: `Api\EventController::index` (`GET /api/events`, paginated 6 per page, `EventResource`) |
| 4. Registration | `RegistrationPanel.vue` (`v-model` fields, hints on blur, field errors, focused `role="alert"` summary); `services/events-api.js` `register()` sends `X-CSRF-TOKEN`; `Api\EventRegistrationController::store` → `StoreEventRegistrationRequest` (422) → `RegistrationService::register`; returns the updated event so the card's seats update without a reload |
| 5. Verify | `tests/js/EventExplorer.test.js` (Vitest, fails on any Vue warning or console error); `tests/Feature/EventApiTest.php`; keyboard and 200% zoom checks in `manual-test.md` (Lab 6 section) |

## Success and boundary cases

| Task | Successful case | Boundary / invalid / unauthorized case |
|---|---|---|
| 1 | `GET /explorer` returns 200 and contains `id="event-explorer"` | JavaScript disabled: the `<noscript>` link sends the user to `/events/browse` |
| 2 | Clicking **Details** emits `select(id)`; the card gets `aria-pressed="true"` and the details panel shows that event | Full event: the card's **Register** button is disabled, so `register` cannot be emitted |
| 3 | `?category=Technology&availability=available` is restored on reload and sent to the API | API returns 500 or the network fails: error message plus **Retry**; an unknown category (`?category=Hacking`) is ignored by the server |
| 4 | Valid POST returns 201; the card changes from "5 seats left" to "4 seats left" with no page reload | Duplicate email, empty fields → 422, each key marks its field; full event → 422 `event` key shown in the summary; missing CSRF token → 419 "Your session expired"; unknown event → 404 |
| 5 | All Vitest and PHPUnit tests pass | Tests cover API failure + Retry and 422; any `console.warn`/`console.error` fails the test |

---

# Lab 5 (Client-Side Scripting)

A Laravel 12 app with progressive JavaScript enhancement, built with Vite and ES modules.
Every page still works with JavaScript disabled; the JavaScript only improves it.

## Setup

```bash
composer install
npm install
cp .env.example .env        # then set your own DB_* values
php artisan key:generate
php artisan migrate --seed
npm run build               # or: npm run dev
php artisan serve           # http://127.0.0.1:8000
```

## Checks

```bash
npm run build       # bundles resources/js/app.js with Vite
php artisan test    # feature tests, including tests/Feature/EventAvailabilityTest.php
```

Manual browser tests (slow network, 404, 422, 500, JavaScript disabled) are in [manual-test.md](manual-test.md).

## Project structure

| File | Purpose |
|---|---|
| `resources/js/app.js` | Entry point; starts each module |
| `resources/js/modules/event-filter.js` | Task 2: filters event cards on the client |
| `resources/js/modules/registration-form.js` | Tasks 3 and 4: form enhancements and availability lookup |
| `resources/js/modules/api.js` | Task 4: `fetchAvailability()` and `ApiError` (fetch, `response.ok`, JSON errors) |
| `app/Http/Controllers/EventAvailabilityController.php` | Task 4: JSON endpoint `GET /events/{event}/availability` |
| `app/Http/Controllers/EventBrowseController.php` | Task 2: server-side filtering for `GET /events/browse` (fallback without JavaScript) |
| `resources/views/events/browse.blade.php` | Filter form and event cards with `data-*` hooks |
| `resources/views/events/index.blade.php` | Registration form with `data-*` hooks and native constraints |
| `tests/Feature/EventAvailabilityTest.php` | Tests for the endpoint and server-side filtering |
| `manual-test.md` | Manual test matrix |

## Tasks

1. **JavaScript modules:** ES modules bundled by Vite. Every behaviour is attached with `addEventListener`
   to `data-*` attributes. There are no inline `onclick` handlers and no global variables.
2. **Progressive filtering:** search text, category and availability filter the cards on the page
   (search is debounced). A visible result count and a polite `aria-live` status update as you filter.
   Without JavaScript, the same form is submitted as a GET request and filtered by the server.
3. **Registration form:** shows a remaining-character counter, reveals the details field only for
   in-person attendance, and gives hints when you leave a field. Native `required`/`maxlength`/`type=email`
   constraints and Laravel `StoreRegistrationRequest` validation are kept. After a failed submission,
   focus moves to the error summary.
4. **Availability fetch:** choosing an event calls the JSON endpoint and shows loading, success,
   empty and error states. The code checks `response.ok`, handles invalid JSON, and uses `AbortController`
   plus a request counter so that outdated requests are cancelled or ignored.
5. **Failure modes:** recorded in `manual-test.md`.
