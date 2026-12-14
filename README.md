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
