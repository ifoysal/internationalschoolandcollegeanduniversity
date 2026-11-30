# 12 — Production Release Checklist (Public Website)

Status: **verified locally** — items marked ✅ were executed and tested;
ops items marked ⬜ require the production environment.

## Application configuration

- ✅ `APP_URL` drives `robots.txt` Sitemap directive and canonical/OG URLs.
  `robots.txt` is now served dynamically by `SiteController@robots`
  (`GET /robots.txt`, `public.robots`) — the old static file with a
  hardcoded `localhost` URL was removed. **Set the real `APP_URL` in
  production `.env` before deploy.**
- ✅ `php artisan route:cache` — builds cleanly (no closure routes).
- ✅ `php artisan config:cache` — builds cleanly.
- ✅ `php artisan migrate:fresh --seed` — all migrations + seeders pass.
- ✅ `php artisan test` — 185/185 passing at time of writing.
- ⬜ Set `APP_ENV=production`, `APP_DEBUG=false`.
- ⬜ `php artisan storage:link` — required on the server so admin CMS
  thumbnails (`asset('storage/…')`) resolve. Verified present locally.
- ⬜ Queue/scheduler: only needed if background jobs are introduced;
  none currently required by the public site.

## Public site surface

- ✅ All public POST endpoints rate-limited (`throttle:10,1`) with CSRF
  and honeypot fields.
- ✅ CMS output escaped; `cta_url`/menu URLs scheme-guarded.
- ✅ Media/documents served through controllers with mime checks,
  `nosniff`, download counting; private media → 404.
- ✅ `/sitemap.xml` dynamic (static routes + programs, campuses,
  announcements, CMS pages, galleries, events, access page).
- ✅ JSON-LD on home (Organization+WebSite), program (Course), campus
  (CollegeOrUniversity), announcement (NewsArticle), event (Event),
  FAQ (FAQPage).
- ✅ Bilingual EN/BN via session locale switcher; `html[lang]` correct.
- ✅ A11y: skip link, focus-visible, aria labels, lazy images,
  reduced-motion support.

## Pre-launch ops (not code)

- ⬜ Point DNS + TLS; force HTTPS (HSTS optional).
- ⬜ Configure web-server rewrite so `robots.txt`/`sitemap.xml` hit
  Laravel (standard `public/` docroot already does).
- ⬜ Database backup schedule + `php artisan backup`-equivalent; test restore.
- ⬜ Log rotation for `storage/logs`.
- ⬜ Smoke test after deploy: `/`, `/programs`, `/admissions/inquire`
  POST, `/sitemap.xml`, `/robots.txt`, `/access`, one CMS page,
  `/media/{id}`.
- ⬜ Verify `APP_URL` appears correctly in sitemap + robots output.
