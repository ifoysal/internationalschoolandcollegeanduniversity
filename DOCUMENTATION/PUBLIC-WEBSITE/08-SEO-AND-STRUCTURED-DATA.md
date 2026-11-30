# 08 — SEO & Structured Data

## Per-page metadata (all indexable public pages)

`<title>` (≤60 chars), meta description (≤155), canonical, robots
index/follow, OG title/description/image/type/url, Twitter card,
`hreflang` en/bn alternates, JSON-LD.

Implementation: `@section('meta')` + shared `components/public/seo-head`
partial reading `$seo` array built by a `SeoData` support class or view
composer. CMS entities carry `seo_title_en/bn`, `seo_description_en/bn`,
`og_image_id`.

## JSON-LD (only where truthful)

| Page | Types |
| --- | --- |
| Home | EducationalOrganization (or School/CollegeOrUniversity per level mix — pick one primary, list `branch` campuses), WebSite (with SearchAction once /search exists) |
| About/leadership | AboutPage, Person (leaders) |
| Program | Course (only with real syllabus data) |
| News article | NewsArticle/Article |
| Event | Event |
| Notice | Article or WebPage |
| FAQ blocks | FAQPage (only where page genuinely lists FAQs) |
| All | BreadcrumbList |

Institution data sourced from `institutions` + `campuses` (real address,
phone, geo if configured). **Never** emit aggregateRating, review counts,
accreditation, or award properties without verified data.

## Technical SEO

- `sitemap.xml` dynamic: static pages + published cms_pages + programs +
  campuses + news/notes/events + resources; excludes drafts, expired,
  noindexed; paginated sitemap index if >50k URLs (unlikely — single file
  + caches).
- `robots.txt` dynamic route: allow public, disallow `/admin`, `/login`,
  `/dashboard`, `/application/track`, query-string tracking params.
- Canonicals on every page; `utm_*` params stripped via canonical.
- 301 via `cms_redirects` + ULID→slug upgrades; 404 → branded view;
  410 for intentionally removed resources.
- Pagination: `rel=next/prev` or crawlable `?page=N` + canonical to page 1
  strategy decided per section; self-canonical per page is simplest.
- Image alt text required by CMS validation; lazy-load below fold,
  `fetchpriority=high` on hero only.
- Internal linking: breadcrumbs + related-content blocks (programs→level,
  news→category).

## Local SEO

Organization `address`/`telephone`/`geo` from real campus data; per-campus
`CollegeOrUniversity`/`School` nodes only if single-campus-per-type is
unambiguous — otherwise one Organization with `location` array.

## Search Console readiness (docs deliverable)

`DOCUMENTATION/PUBLIC-WEBSITE/` addendum at Phase 8: verification meta-tag
instructions, sitemap submission steps, canonical inspection, coverage &
CWV monitoring checklist. No claims of indexing/verification.
