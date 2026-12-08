# Deployment checklist — Campus Events Portal (Lab 8)

This is the checklist I would follow to put the portal on a real server. I have **not**
deployed it; the course only asks for the checklist. It contains no real hostnames,
passwords or keys — every value in `<angle brackets>` is a placeholder.

## 1. Environment (`.env` on the server only, never in Git)

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false` (with `true`, Laravel shows stack traces, SQL and file paths)
- [ ] `APP_KEY` generated on the server with `php artisan key:generate` (never copied from my laptop)
- [ ] `APP_URL=https://<portal-host>`
- [ ] `LOG_LEVEL=warning` (or `info` if registration logs are wanted), `LOG_CHANNEL=daily`
- [ ] `DB_USERNAME=<app-user>`, `DB_PASSWORD=<generated-password>` from the server's secret store
- [ ] `.env` file permission readable only by the web server user (`chmod 600`)
- [ ] `php artisan about` shows Environment `production`, Debug Mode `OFF`

## 2. HTTPS, proxy and host

- [ ] TLS certificate installed; HTTP redirects to HTTPS at the web server / load balancer
- [ ] `TRUSTED_PROXIES=<load-balancer-ip>` only if a proxy is in front (never `*` on a shared network);
      read by `config/trustedproxy.php`
- [ ] `TRUSTED_HOSTS=^<portal-host-regex>$` so a fake `Host` header is rejected
      (`config/security.php`, `trustHosts()` in `bootstrap/app.php`)
- [ ] `SANCTUM_STATEFUL_DOMAINS=<portal-host>` so the Vue explorer can use the session login
- [ ] Check that HSTS (`Strict-Transport-Security`) appears on HTTPS responses (`SecurityHeaders` middleware)

## 3. Sessions and cookies

- [ ] `SESSION_SECURE_COOKIE=true` (also the default when `APP_ENV=production`, see `config/session.php`)
- [ ] `SESSION_HTTP_ONLY=true` (default), `SESSION_SAME_SITE=lax`
- [ ] `SESSION_ENCRYPT=true`, `SESSION_LIFETIME=120`
- [ ] `SESSION_DRIVER=database` or `file` on local disk, not shared with other apps
- [ ] Login throttling is active: 5 failed tries per email + IP lock for 60 s (`LoginRequest`),
      20 login posts per minute per IP (`throttle:login`)

## 4. MySQL / MariaDB — least privilege

- [ ] Separate database `campus_events` and separate account, e.g.
      `CREATE USER '<app-user>'@'<app-server-ip>' IDENTIFIED BY '<generated-password>';`
- [ ] Runtime grants only: `GRANT SELECT, INSERT, UPDATE, DELETE ON campus_events.* TO '<app-user>'@'<app-server-ip>';`
- [ ] A different migration account with `CREATE, ALTER, DROP, INDEX, REFERENCES` used only during deployment
- [ ] No `root` account in `.env`; database port not open to the internet
- [ ] Never run `php artisan db:seed` in production (the seeder also refuses when `APP_ENV=production`)

## 5. Release steps

```bash
php artisan down --retry=60                      # maintenance page
git fetch --tags && git checkout <release-tag>
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force                      # with the migration account
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan up
```

- [ ] `composer audit` and `npm audit` clean, or every high finding justified in `SECURITY-REVIEW.md`
- [ ] `php artisan test` passed on the release tag before deployment
- [ ] After `config:cache`, `env()` is not called outside `config/` (otherwise values become `null`)

## 6. Backups

- [ ] Before every migration: `mysqldump --single-transaction --routines campus_events > <backup-dir>/campus_events-<date>.sql`
- [ ] Daily automatic dump, kept 14 days, stored outside the web root and outside Git (`*.sql` is git-ignored)
- [ ] Restore tested once on a copy database, not only "backup created"

## 7. Logging and monitoring

- [ ] `storage/logs` writable by the web server, not reachable from the web (only `public/` is the web root)
- [ ] Logs contain operation names, user IDs, resource IDs and correlation IDs only — no passwords,
      tokens, session IDs, emails or request bodies (checked in Lab 7 `ErrorFormatAndLoggingTest`)
- [ ] Log rotation (`LOG_CHANNEL=daily`, `LOG_DAILY_DAYS=14`)
- [ ] Alerts for 5xx errors and many `auth.login_locked` lines

## 8. Rollback

1. `php artisan down`
2. `git checkout <previous-release-tag>` and `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`
3. If the release had a migration: `php artisan migrate:rollback --step=<n> --force`, or restore the dump
   taken in step 6 when a rollback would lose data
4. `php artisan optimize:clear` then `php artisan config:cache && php artisan route:cache && php artisan view:cache`
5. `php artisan up`, open the home page, log in with a test account, check `storage/logs`
6. Write down what failed before trying the release again
