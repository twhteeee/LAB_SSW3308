# Security Review: Campus Events Portal (Lab 8)

Reviewed: 2026-12-20. Stack: Laravel 12, Blade, Vue 3, Sanctum, MySQL.

## 1. Assets

| Asset                                           | Why it matters                               |
| ----------------------------------------------- | -------------------------------------------- |
| User accounts, roles and password hashes        | Account takeover, privilege escalation       |
| Registrations (name, email, attendance details) | Personal data of students                    |
| Events and ownership (`events.user_id`)         | Organizers must only manage their own events |
| Seat capacity (`seats_taken`)                   | Business integrity (no overbooking)          |
| `.env`, logs, database dumps                    | Contain secrets and personal data            |

## 2. Entry points

| Entry point                                     | Who can call it               | Input                                                             |
| ----------------------------------------------- | ----------------------------- | ----------------------------------------------------------------- |
| POST `/registrations` (public form)             | anyone                        | name, email, event_id, attendance_mode, terms, attendance_details |
| POST `/api/events/{id}/registrations` (Vue)     | logged-in student             | attendance_mode, terms (name and email come from the account)     |
| POST `/login`, POST `/logout`                   | guest / logged-in user        | email, password                                                   |
| `/organizer/events/*` (Blade CRUD)              | organizer who owns the event  | event fields, attendee name and email                             |
| `/api/v1/*`                                     | public read; role-based write | JSON, query string (filter, sort, page)                           |
| GET `/events/browse`, `/api/events`             | anyone                        | search and category query strings                                  |
| Request headers (`Host`, `X-Forwarded-For`, ID) | anyone                        | used for links, rate limits and log IDs                           |

## 3. Trust boundaries

    [ Browser: Blade pages + Vue app ]            untrusted: every byte it sends
               |  (1) HTTP(S): cookies, CSRF token, JSON, query strings
               v
    [ Laravel: middleware -> policies -> FormRequests -> services ]   trusted code, untrusted input
               |  (2) SQL over TCP as a limited user (`campus_app` in production)
               v
    [ MySQL ]                                      trusted store, must not be reachable from outside

Boundary 1 is where input validation, CSRF, authentication and authorization apply. Boundary 2 is where
parameter binding and DB privileges apply.

## 4. Threats (score = likelihood x impact, each 1 to 3; 6 or more is High)

All tests are in `tests/Feature/SecurityTest.php` unless another file is named.

| ID  | Threat                                                                            | L   | I   | Score    | Control                                                                                                     | Test                                                                                                                                             |
| --- | --------------------------------------------------------------------------------- | --- | --- | -------- | ----------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| T1  | Broken access control on the organizer area                                       | 3   | 3   | 9 High   | `auth` and `can:` middleware in `routes/web.php`, `EventPolicy`, `authorize()` in each Form Request         | `test_organizer_area_requires_login_and_role`, `test_form_request_denies_a_non_owner_even_if_the_route_forgets_the_policy`, `AccessMatrixTest`   |
| T2  | IDOR: reading or changing another user's registration or event by changing the ID | 2   | 3   | 6 High   | `RegistrationPolicy::view`, `EventPolicy::update`, 404 for hidden drafts                                    | `test_user_cannot_read_another_users_registration_by_changing_the_id`, `test_organizer_cannot_change_another_organizers_event_by_changing_the_id` |
| T3  | Mass assignment of `user_id`, `seats_taken`, `role` or identity fields            | 2   | 3   | 6 High   | `$fillable`, `validated()` only, identity taken from the account                                            | `test_event_update_ignores_ownership_and_seat_fields`, `test_student_cannot_register_as_someone_else`                                            |
| T4  | CSRF on registration, CRUD, login and logout                                      | 2   | 3   | 6 High   | Laravel CSRF middleware, `@csrf`, `X-CSRF-TOKEN` in `events-api.js`, Sanctum `statefulApi()`, SameSite=Lax  | `test_post_without_csrf_token_is_rejected`, `test_state_changing_routes_all_need_a_csrf_token`, `test_api_calls_that_use_the_session_cookie_need_a_csrf_token` |
| T5  | Stored or reflected XSS through event text or search                              | 2   | 3   | 6 High   | Blade `{{ }}`, Vue `{{ }}`, no `v-html` or `innerHTML`                                                      | `test_event_text_is_escaped_in_html`, `test_no_unsafe_html_sinks_in_templates`, XSS case in `EventExplorer.test.js`                              |
| T6  | Credential stuffing and brute force on `/login`                                   | 3   | 2   | 6 High   | `login` limiter: 5/min per account and IP, 20/min per IP; one generic error message                         | `test_login_is_throttled_after_repeated_failures`, `test_trying_many_accounts_from_one_address_is_throttled`                                     |
| T7  | Secrets committed or exposed (`.env`, dumps, logs, keys)                          | 2   | 3   | 6 High   | `.gitignore`, placeholders in `.env.example`, demo seeder refuses to run in production                      | `test_secret_files_are_git_ignored`, `test_env_example_contains_placeholders_only`, `test_demo_accounts_cannot_be_seeded_in_production`          |
| T8  | Registration spam on the registration endpoints                                   | 3   | 2   | 6 High   | `registrations` limiter: 10/min per user, or per IP for guests                                              | `test_public_registration_endpoint_is_rate_limited`, `test_api_registration_is_rate_limited_per_user`                                            |
| T9  | SQL injection or crashes through search, sort and field types                     | 1   | 3   | 3 Medium | Eloquent bindings, sort allowlist, `Event::scopeTitleContains`, type, length and range rules                | `test_sql_injection_strings_are_treated_as_data`, `test_array_input_does_not_crash_the_application`, `test_out_of_range_event_input_is_rejected` |
| T10 | Session fixation or hijack                                                        | 1   | 3   | 3 Medium | `regenerate()` on login, `invalidate()` on logout, HttpOnly, Secure by default in production                | `AuthenticationTest`, `test_session_cookie_is_http_only_and_same_site`, `test_session_cookie_is_secure_by_default_in_production`                 |
| T11 | Stack traces or internals leaked in errors                                        | 2   | 2   | 4 Medium | `APP_DEBUG=false`, `ApiExceptionRenderer`                                                                   | `test_server_errors_do_not_leak_internals`                                                                                                       |
| T12 | Overbooking through a race condition                                              | 2   | 2   | 4 Medium | Transaction and `lockForUpdate` in `RegistrationService`                                                    | `EventCrudTest` (full event, rollback). A true parallel race is not automated                                                                    |
| T13 | Known-vulnerable dependencies                                                     | 2   | 2   | 4 Medium | `composer audit`, `npm audit`, lock files                                                                   | Section 6                                                                                                                                        |
| T14 | Over-privileged database account                                                  | 1   | 3   | 3 Medium | Separate runtime and migration accounts                                                                     | `deployment-checklist.md`, section 4 (manual `SHOW GRANTS`)                                                                                      |
| T15 | Clickjacking and MIME sniffing                                                    | 1   | 2   | 2 Low    | `SecurityHeaders` middleware                                                                                | `test_security_headers_are_present`                                                                                                              |
| T16 | Forged `Host` or `X-Forwarded-For` header                                         | 1   | 3   | 3 Medium | `trustHosts` in `bootstrap/app.php`, no proxy trusted unless listed in `TRUSTED_PROXIES`                    | `test_unknown_host_header_is_rejected_in_production`, `test_faked_forwarded_address_does_not_reset_the_login_limit`                              |

Every High risk (T1 to T8) has a control and at least one automated test.

## 5. Audit findings and fixes

### Fixed in Lab 8

| #   | Finding                                                                                                          | Fix                                                                                              |
| --- | ---------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------ |
| F1  | Form Requests always returned `true` from `authorize()`, so a route without `can:` would have been open          | `authorize()` asks the policy (`SaveEventRequest` and the three registration requests)           |
| F2  | The login limit was per IP only: one user's failures locked out everyone on the same network                     | Two limits: per account and IP, and per IP (`AppServiceProvider`)                                |
| F3  | Registration endpoints had no rate limit                                                                         | `throttle:registrations` on all three routes                                                     |
| F4  | `/events/browse?q[]=x` and `/api/events?search[]=x` returned a 500; organizer forms also cast arrays to text     | `Event::scopeTitleContains`; `string` and `bail` rules                                           |
| F5  | On the Browse page, `%` and `_` in a search acted as wildcards                                                   | Escaped in `Event::scopeTitleContains`                                                           |
| F6  | Event dates had no upper limit                                                                                   | `before:+5 years` in `SaveEventRequest`                                                          |
| F7  | No security headers                                                                                              | `SecurityHeaders` middleware, global, so error pages have them too                               |
| F8  | Any `Host` header was accepted in production                                                                     | `trustHosts` allows only the host in `APP_URL`                                                   |
| F9  | Session cookies were not forced to be Secure in production                                                       | `config/session.php` defaults to Secure when `APP_ENV=production`                                |
| F10 | `.gitignore` did not cover `*.sql`, `*.log`, `*.pem`, `*.key` or other `.env.*` files                            | Rules added. `.env`, dumps and logs were never committed (checked with `git log --all`)          |
| F11 | The seeder creates accounts with the known password `password`                                                   | `DatabaseSeeder` stops when the environment is production                                        |
| F12 | Vulnerable dependencies                                                                                          | Section 6                                                                                        |

Of the 35 test cases in `SecurityTest`, 15 fail when run against the Lab 7 source and all pass now.

### Already correct from earlier labs, re-checked with tests

- Organizer routes require login and ownership, and the Lab 7 access matrix still passes.
- CSRF tokens are required on every state-changing route.
- Login regenerates the session; logout invalidates it. Passwords use Laravel's `hashed` cast (bcrypt).
- Capacity cannot be set below the seats already taken.
- Output is escaped in Blade and Vue.

## 6. Dependency audit

| Date       | Command                | Before                                                         | Action                                                                                          | After                  |
| ---------- | ---------------------- | -------------------------------------------------------------- | ----------------------------------------------------------------------------------------------- | ---------------------- |
| 2026-12-20 | `composer audit`       | 82 advisories in 14 packages: 12 high, 55 medium, 15 low       | `composer update` within the existing version ranges (Laravel 12.70.2 to 12.77.0, Symfony 7.4.x) | 0 advisories           |
| 2026-12-20 | `npm audit`            | 8 vulnerable packages: 2 critical (`tinypool`, `vitest`), 6 moderate | `vitest` 3.2.7 to 4.1.12, which no longer uses `tinypool`                                  | 5 moderate, 0 high     |
| 2026-12-20 | `npm audit --omit=dev` | 0                                                              | None needed                                                                                     | 0                      |

**Accepted: 5 moderate npm findings.** They come from `glob` and `minimatch`, used by `@vue/test-utils` (through
`js-beautify`). This is a test tool: it is not in the built site and only reads our own files. The only fix npm
offers is a downgrade to `@vue/test-utils` 2.4.11. Check again at the next update.

## 7. Residual risks

- The Content-Security-Policy does not restrict scripts yet, because Bootstrap loads from a CDN. The CDN files are
  protected with `integrity` hashes. Next step: a `script-src` rule in report-only mode.
- Email addresses are not verified. The public form does not store anything, and API registrations use the account email.
- Rate limits for guests are per IP, so many guests behind one campus address share the same 10 per minute.
- There is no multi-factor login or password reset.
- The local MySQL user can also change tables, because it runs the migrations. Production needs the two accounts
  described in `deployment-checklist.md`.
