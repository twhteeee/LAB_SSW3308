# Deployment Checklist: Campus Events Portal

Work from top to bottom. Never put real values in this file or in Git: passwords and keys belong only in the
server's `.env` or a secret manager.

## 1. Environment

- [ ] `.env` is created on the server, readable only by the app user (`chmod 600 .env`)
- [ ] `php artisan key:generate` was run once on the server. Keep `APP_KEY` safe: changing it logs everyone out
- [ ] These values are set:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://events.example.com
LOG_LEVEL=warning
LOG_STACK=daily
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
SESSION_ENCRYPT=true
SANCTUM_STATEFUL_DOMAINS=events.example.com
TRUSTED_PROXIES=
DB_USERNAME=campus_app
DB_PASSWORD=<from the secret manager>
```

`LOG_LEVEL=warning` hides the `auth.login` and `registration.created` lines. Use `info` if you need that audit trail.

## 2. HTTPS and web server

- [ ] The web root is `public/`, not the project folder
- [ ] A valid certificate is installed and renews automatically
- [ ] HTTP redirects to HTTPS. The app then sends `Strict-Transport-Security` (`SecurityHeaders` middleware)
- [ ] `expose_php = Off` in `php.ini`
- [ ] `storage/` and `bootstrap/cache/` are the only folders the app user can write to

## 3. Trusted proxy and host

- [ ] `APP_URL` has the real host name. Any other `Host` header gets a 400, including health checks on `/up`
- [ ] Behind a load balancer: `TRUSTED_PROXIES` lists its addresses, for example `10.0.0.5,10.0.0.6`. Without this,
      Laravel sees plain HTTP and one shared client IP
- [ ] No load balancer: `TRUSTED_PROXIES` stays empty. Do not use `*`, which lets clients fake their IP

## 4. MySQL accounts (least privilege)

- [ ] The app does not connect as `root`, and port 3306 is closed to the internet
- [ ] There are two accounts, one for the running app and one for migrations:

```sql
CREATE USER 'campus_app'@'localhost' IDENTIFIED BY '<app password>';
GRANT SELECT, INSERT, UPDATE, DELETE ON campus_event_laravel.* TO 'campus_app'@'localhost';

CREATE USER 'campus_migrate'@'localhost' IDENTIFIED BY '<migration password>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
    ON campus_event_laravel.* TO 'campus_migrate'@'localhost';
```

- [ ] `SHOW GRANTS FOR 'campus_app'@'localhost';` shows no `CREATE`, `ALTER` or `DROP`

## 5. Before each release

- [ ] `php artisan test`, `npm test` and `vendor/bin/pint --test` pass
- [ ] `composer audit` and `npm audit --omit=dev` show no high or critical findings
- [ ] The current release is tagged, so there is a version to go back to
- [ ] A fresh database backup exists (section 7)

## 6. Release

```bash
php artisan down
git fetch --tags && git checkout <new tag>
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# Clear cached config first, or the migration account below is ignored
php artisan config:clear
DB_USERNAME=campus_migrate DB_PASSWORD="$MIGRATE_PASSWORD" php artisan migrate --force

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
php artisan up
```

- [ ] Do not run `db:seed`. Its accounts use a known password, and `DatabaseSeeder` refuses to run in production
- [ ] After any change to `.env`, run `php artisan config:cache` again

## 7. Backups

- [ ] A daily `mysqldump --single-transaction campus_event_laravel` is stored encrypted, on another machine
- [ ] Backups are kept outside the project folder (`*.sql` is git-ignored as a second safeguard)
- [ ] Old backups are deleted on schedule, because they contain student names and emails
- [ ] A restore into a test database has been tried, and the date written down

## 8. Logging

- [ ] Logs rotate (`LOG_STACK=daily`) and are not reachable from the web
- [ ] Someone is alerted about `ERROR` lines and many `auth.login_failed` lines
- [ ] Logs contain IDs only, no passwords or tokens (`LoggingTest::test_login_logs_contain_no_credentials`)

## 9. Check after release

| Check                                                                       | Expected                                  |
| --------------------------------------------------------------------------- | ----------------------------------------- |
| `curl -I https://events.example.com/login`                                  | 200, security headers, cookies `secure`   |
| `curl -I http://events.example.com/login`                                   | Redirect to HTTPS                         |
| `curl -H "Host: evil.example.com" -k https://<server IP>/login`             | 400                                       |
| `curl https://events.example.com/.env`                                      | 403 or 404                                |
| `curl https://events.example.com/no-such-page`                              | 404 page without a stack trace            |
| `curl -X POST https://events.example.com/registrations`                     | 419 (missing CSRF token)                  |
| Log in, open an event, log out                                              | Works                                     |

## 10. Rollback

1. `php artisan down`
2. Only if the new migrations break the old code: run
   `php artisan migrate:rollback --step=<number of new migrations>` with the migration account, as in section 6.
   This can delete data in new columns, so restore the backup instead if that data matters.
3. `git checkout <previous tag>`
4. `composer install --no-dev --optimize-autoloader && npm ci && npm run build`
5. `php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan queue:restart`
6. `php artisan up`, then repeat section 9
