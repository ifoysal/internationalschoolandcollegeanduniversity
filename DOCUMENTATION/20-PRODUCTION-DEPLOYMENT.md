# Production Deployment Checklist — Institutional ERP

Scope: full ERP (admin + self-service portals + public website).
Companion to `PUBLIC-WEBSITE/12-PRODUCTION-RELEASE-CHECKLIST.md`
(public-site specifics). Items marked ✅ verified in repo;
⬜ require the production environment.

## 1. Environment

| Item | Status | Notes |
|---|---|---|
| `APP_ENV=production`, `APP_DEBUG=false` | ⬜ | Must be set; debug leaks stack traces/secrets |
| `APP_KEY` generated | ✅ | `php artisan key:generate`; never commit `.env` |
| `APP_URL` correct (https) | ⬜ | Drives sitemap.xml, robots.txt Sitemap line, OG URLs, signed routes |
| `DB_*` credentials | ⬜ | MySQL 8; charset `utf8mb4` |
| `SESSION_SECURE_COOKIE=true` | ⬜ | Behind TLS; `SESSION_DRIVER=database` already set |
| `QUEUE_CONNECTION=database` | ✅ | `jobs`/`job_batches`/`failed_jobs` tables exist |
| `CACHE_STORE=database` | ✅ | `cache` table exists; menu/portal caches rely on it |
| `MAIL_MAILER` real SMTP | ⬜ | Default `log`; scheduled-report emails + password resets need SMTP |
| SMS/push provider keys | ⬜ | `sms_logs`/`email_logs`/`push_subscriptions` tables ready; adapters pending |

## 2. Deploy steps (order matters)

```
composer install --no-dev --optimize-autoloader
git pull / upload release
php artisan migrate --force          # 95 migrations; never migrate:fresh on prod
php artisan db:seed --class=PermissionSeeder   # only if permissions changed
php artisan storage:link              # public disk → public/storage (CMS media)
php artisan config:cache
php artisan route:cache               # verified: all routes cache-safe (no closures)
php artisan view:cache
php artisan event:cache               # if events are used
```

After code changes: `php artisan optimize:clear` then re-cache.

## 3. Long-running processes

| Process | Command | Why |
|---|---|---|
| Queue worker | `php artisan queue:work --tries=3 --timeout=90` (systemd/supervisor) | `QUEUE_CONNECTION=database`; mailables/notifications |
| Scheduler cron | `* * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1` | Runs `reports:run-scheduled` daily (scheduled report CSV emails) |

Without the cron, scheduled reports silently never run.

## 4. Data protection

- ⬜ Nightly `mysqldump` (or provider snapshots) — financial records are
  immutable by design; recovery = restore + audit, not edits
- ⬜ Off-site backup of `storage/app` (uploaded media, issued documents,
  `report-exports/` CSVs on the local disk)
- ⬜ `.env` outside webroot / unreadable by web user; secrets never in repo

## 5. Security verification (post-deploy)

- ✅ Security headers middleware active: `X-Content-Type-Options`,
  `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS
- ✅ Login + OTP rate-limited (`RateLimiter` in auth controllers)
- ✅ All admin routes behind `permission:*` middleware; campus scope via
  `CampusScopeService`/policies — spot-check IDOR on a non-admin account
- ✅ Upload whitelist: jpg/jpeg/png/webp/gif/pdf, 10 MB (SVG excluded — XSS)
- ⬜ Verify `APP_DEBUG=false` (visit a bad route → generic 500, no trace)
- ⬜ Confirm `storage/` not executable; media served via `public.media.show`
  for private-visibility files

## 6. Smoke test (post-deploy, ~15 min)

1. `/` homepage EN+BN (`/locale/bn`), sitemap.xml, robots.txt
2. Login as institution admin → dashboard KPIs render
3. `/admin/analytics` + one report from `/admin/reports/catalog` + CSV export
4. Create a notice → publish → verify `notice_recipients` rows
5. Issue a document → verify `/verify-document/{token}` publicly
6. Fee invoice → payment → journal entries visible in ledger report
7. `php artisan reports:run-scheduled` manually once → check `export_batches`

## 7. Rollback

- Code: redeploy previous release; migrations are additive — avoid
  `migrate:rollback` on prod unless a migration is known-bad
- Data: restore from backup; audit_logs provide the change trail

## 8. Known gaps at release

- SMS/email/push provider adapters not yet implemented (log tables exist)
- SRS system tables created (migration 191) but webhook dispatch,
  import pipeline, and background-job instrumentation not yet wired
- phpunit runs on SQLite `:memory:`; run one MySQL-backed test pass before release
