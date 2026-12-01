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
| SMS provider keys | ⬜ | Alpha SMS / BulkSMSBD drivers ready (`config/sms.php`); OTP-via-SMS needs `QUEUE_CONNECTION` worker |
| Payment gateway keys | ⬜ | bKash/Nagad/Rocket/SSLCommerz/aamarPay/UddoktaPay/ZiniPay drivers ready (`config/payment.php` + `payment_gateways` table); enable per-institution via `/admin/payment-gateways` |

## 2. Deploy steps (order matters)

```
composer install --no-dev --optimize-autoloader
git pull / upload release
php artisan migrate --force          # 100 migrations; never migrate:fresh on prod
php artisan db:seed --class=PermissionSeeder   # only if permissions changed
php artisan storage:link              # public disk → public/storage (CMS media)
php artisan config:cache
php artisan route:cache               # verified: all routes cache-safe (no closures)
php artisan view:cache
php artisan event:cache               # if events are used
```

After code changes: `php artisan optimize:clear` then re-cache.

### Shared hosting / cPanel variant (document root cannot be `public/`)

When the host only lets you point a domain at the project folder itself
(typical cPanel "Addon Domain" without docroot override):

1. Upload the project so that `public/index.php`, `app/`, `.htaccess`
   (repo root) all sit in the domain's document root.
2. The root `.htaccess` rewrites every request into `public/` — Laravel's
   `public/.htaccess` then routes non-file requests to `index.php`.
   Canonical `/public/...` URLs are 301-redirected away automatically.
3. **Do NOT delete the root `.htaccess`.** If the host DOES allow setting
   the document root, point it at `public/` instead and remove the root
   `.htaccess` — that is the preferred setup.
4. Create `.env` from `.env.example` on the server (never upload the local
   one), run `php artisan key:generate`, then `migrate --force` and the
   cache commands above via SSH or cPanel Terminal/cron.
5. File permissions: `storage/` and `bootstrap/cache/` must be writable by
   the PHP user (755/775 typically; `chmod -R ug+rwx storage bootstrap/cache`
   over SSH). `public/storage` symlink via `php artisan storage:link`.
6. Set in `.env`: `APP_ENV=production`, `APP_DEBUG=false`,
   `APP_URL=https://your-domain`, `SESSION_SECURE_COOKIE=true`,
   `SESSION_DOMAIN` = your domain (or leave `null` for host-only), and
   `TRUSTED_PROXIES` if the host runs a reverse proxy / Cloudflare.
7. Ensure `mod_rewrite` is enabled (cPanel: it is, by default). Without it
   the dotfile block still applies but routing will not — check with a
   request to `/login` (should render, not 404 a directory listing).
8. Exclude from upload if hand-copying via FTP: `.git/`, `tests/`,
   `DOCUMENTATION/`, `*.md` at root, `.phpunit.result.cache`, `.kilo/`,
   `.env` (create fresh on server). `vendor/` can be uploaded or rebuilt
   with `composer install --no-dev --optimize-autoloader` over SSH.

## 3. Long-running processes

| Process | Command | Why |
|---|---|---|
| Queue worker | `php artisan queue:work --tries=3 --timeout=90` (systemd/supervisor) | `QUEUE_CONNECTION=database`; mailables/notifications |
| Scheduler cron | `* * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1` | Runs `reports:run-scheduled` daily + `payments:expire` hourly + `webhooks:dispatch` every minute |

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
8. Self-service: student/parent login → `/me` student card → unpaid invoice → **Pay Now** → `/payments/checkout/{invoice}` → gateway picker (only if a gateway is enabled+configured)
9. Webhook endpoint: create at `/admin/webhooks`, trigger `event.published` via internal events, run `php artisan webhooks:dispatch` → delivery row in `webhook_events`

## 7. UAT checklist (business flows)

Academic:
- [ ] Academic year/term → faculty → department → program → class → section setup
- [ ] Student admission → offer → accept → enrollment → subjects
- [ ] Course registrations per term; attendance session open→mark→close→correction approve
- [ ] Exam session → exam → subjects → candidates → marks → submit/moderate → calculate → publish → student sees result
- [ ] Semester result → standing; transcript issue; document verify token publicly

Finance:
- [ ] Fee type/structure → assignment → invoice → issue (journal Dr AR/Cr income) → payment → allocation → receipt
- [ ] Partial payment toggle, late fee %, expense approve/pay, refund request→approve→process (reversal journal)
- [ ] Payroll period → run → calculate → approve → pay (salary journal); trial balance / ledger / cashbook reconcile
- [ ] Online payment: checkout → sandbox gateway → callback → invoice settled (needs gateway credentials)

Operations:
- [ ] Library issue/return/fine; transport allocation; hostel bed allocate/visitor/complaint
- [ ] Inventory PR→PO→GRN→stock ledger; asset register
- [ ] Notice publish → recipients; internal message; internal event RSVP
- [ ] Issued document (TC/certificate) → `/verify-document/{token}` shows valid

Security:
- [ ] OTP login via email and SMS channel; session idle timeout; login throttle lockout
- [ ] Permission-denied → `security_events` row; file download → `file_access_logs` row
- [ ] Scheduled report runs via cron → CSV emailed + `export_batches` row

## 8. Rollback

- Code: redeploy previous release; migrations are additive — avoid
  `migrate:rollback` on prod unless a migration is known-bad
- Data: restore from backup; audit_logs provide the change trail

## 9. Known gaps at release

- Push notification provider not yet implemented (`push_subscriptions` table ready)
- Email delivery is SMTP-only via `MAIL_MAILER`; no dedicated provider adapter
- phpunit runs on SQLite `:memory:`; run one MySQL-backed test pass before release
- Payment gateways and SMS providers need live credentials; drivers are
  implemented and tested against faked HTTP — verify sandbox end-to-end
  per gateway before enabling in production
