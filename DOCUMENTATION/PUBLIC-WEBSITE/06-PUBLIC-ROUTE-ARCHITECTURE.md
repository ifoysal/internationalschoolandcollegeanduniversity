# 06 — Public Route Architecture

All public routes live in `routes/web.php` (or `routes/public.php` registered
in `bootstrap/app.php` if the file grows — decide at Phase 2; web.php is
acceptable since there is no route caching requirement yet).

## Conventions

- Names: `public.<area>.<action>`.
- Model binding by `slug` where slugs exist; ULID fallback redirects to slug
  URL (301) for legacy links.
- Middleware: `web` (default), `throttle` on all POST forms, `locale`
  (custom middleware setting `app()->setLocale()` from session, default
  configurable), `public.cache` headers optional later.
- No public route may expose admin controllers or bypass Policies for
  private data — public controllers only query `published()`/`active`
  scopes.

## Route groups (target)

```
/                                   public.home
/about[/...]                        public.about.*        (cms_pages type=about)
/academics[...]                     public.academics.*
/programs, /programs/{slug}         public.programs.*     (extend existing)
/curriculum                         public.curriculum.index
/admissions[...]                    public.admissions.*
/apply, /apply/{session}            public.apply.*
/application/track                  public.application.track (POST + GET token)
/campuses, /campuses/{slug}         public.campuses.*     (add show)
/campus-visit                       public.campus-visit.*
/student-life/...                   public.student-life.*
/research/...                       public.research.*     (feature-flagged)
/news[/...], /notices[/...], /events[/...]   public.{news,notices,events}.*
/resources[/...], /gallery[/...]    public.{resources,gallery}.*
/student-services, /parent-services public.services.*
/contact, /request-information      public.contact.*
/search                             public.search
/privacy-policy, /terms             public.legal.*
/locale/{locale}                    locale.switch
/sitemap.xml                        seo.sitemap
robots.txt                          served dynamically or static+route
```

## Redirects & compatibility

- `/announcements*` → `/notices*` 301 (keep admin routes unchanged).
- Old ULID URLs (`/programs/{ulid}`) → 301 to slug URL.
- `cms_redirects` checked by middleware before 404.

## Submission endpoints (all POST + throttle + honeypot)

```
POST /contact                → contact_messages (exists)
POST /request-information    → admission_inquiries (source=website_form)
POST /apply                  → admission_inquiries (source=apply)
POST /campus-visit           → campus_visit_requests
POST /application/track      → token-verified lookup (rate-limited)
POST /locale/{locale}        → session locale
```

## Admin additions

`/admin/website/*` group behind `auth` + `password.changed` +
`permission:website.*` — pages, menus, sections, banners, media,
documents, faqs, testimonials, leadership, galleries, redirects,
inquiries, visits, approvals, revisions, settings.
