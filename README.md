# Campus Event Portal: Lab 8 (Web Security)

Lab 8 reviews and hardens the portal. The threat model, findings and audit results are in
[SECURITY-REVIEW.md](SECURITY-REVIEW.md); production steps are in [deployment-checklist.md](deployment-checklist.md).

## Lab 8 checks

```bash
composer install && npm install
vendor/bin/pint --test                        # formatter
php artisan test                              # all PHPUnit tests
php artisan test --filter=SecurityTest        # Lab 8 only
npm test && npm run build
composer audit && npm audit --audit-level=high
```

## Lab 8 completion evidence

Tests are in `tests/Feature/SecurityTest.php` unless another file is named.

| Task                              | Where                                                                                                                          | Successful case                                                                       | Invalid or unauthorized case                                                                                                                             |
| --------------------------------- | ------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1. Threat model                   | `SECURITY-REVIEW.md`, sections 1 to 4: 16 threats, 8 of them High, each with a control and test                                | `test_organizer_area_requires_login_and_role` (owner: 200)                            | The same test: guest goes to login, student gets 403                                                                                                     |
| 2. Input, output and requests     | `app/Http/Requests/*`, `Event::scopeTitleContains`, Blade and Vue templates                                                    | `test_post_with_a_valid_csrf_token_is_accepted`                                       | `test_post_without_csrf_token_is_rejected` (419), `test_out_of_range_event_input_is_rejected` (422), `test_event_text_is_escaped_in_html`                |
| 3. Authentication, authorization  | `LoginController`, `LoginRequest`, limiters in `AppServiceProvider`, `config/session.php`, `EventPolicy`, `RegistrationPolicy` | Student opens their own registration: 200; `AuthenticationTest` (session regenerated) | `test_user_cannot_read_another_users_registration_by_changing_the_id` (403), `test_login_is_throttled_after_repeated_failures` (429), `AccessMatrixTest` |
| 4. Configuration and dependencies | `.gitignore`, `.env.example`, `composer.lock`, `package-lock.json`; results in `SECURITY-REVIEW.md`, section 6                 | `test_env_example_contains_placeholders_only`; `composer audit` reports 0             | `test_secret_files_are_git_ignored`, `test_demo_accounts_cannot_be_seeded_in_production`                                                                 |
| 5. Production controls            | `deployment-checklist.md`, `SecurityHeaders` middleware, `trustHosts` in `bootstrap/app.php`, `config/trustedproxy.php`        | `test_https_responses_send_hsts_in_production`                                        | `test_unknown_host_header_is_rejected_in_production` (400), `test_server_errors_do_not_leak_internals`                                                   |
