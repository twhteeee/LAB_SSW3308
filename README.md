# Campus Event Portal: Lab 5 (Client-Side Scripting)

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
