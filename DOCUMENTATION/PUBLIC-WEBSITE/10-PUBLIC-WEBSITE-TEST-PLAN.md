# 10 — Public Website Test Plan

PHPUnit 12 feature tests under `tests/Feature/Public/` and `tests/Feature/Admin/Website/`.
RefreshDatabase; factories for new models.

## Public site

- Homepage 200 + renders CMS sections in order + falls back gracefully when
  no CMS content exists.
- Every public GET route returns 200 for published content, 404 for draft/
  expired/unpublished.
- Locale switch: `/locale/bn` sets session, Bangla content renders, persists.
- Program index filters (level/campus/curriculum) + pagination.
- Program/campus detail by slug; ULID URL 301s to slug.
- News/notice/event/resource index + show; expired notice hidden + archived.
- Announcements → notices redirect.
- Search returns only published records across types; empty state; excludes
  drafts.
- sitemap.xml contains published URLs only; robots.txt disallows admin paths.
- Canonical/OG/JSON-LD present on key pages; no fake ratings.
- 404 page branded; cms_redirect 301 honored.

## CMS admin

- Permission gates: `website.*` 403 without permission.
- Page CRUD: draft → submit → approve → publish → schedule → expire →
  archive; invalid transitions rejected.
- Revisions: update creates revision; restore works.
- Menu: ordering, nested items, broken-route validation.
- Homepage sections: ordering, visibility windows, scope filters.
- Media upload: valid image OK; exe/php/oversize rejected; alt required.
- Bilingual: bn fields saved/validated; mixed-locale fallback.

## Admission funnel

- Inquiry submit: valid → record + activity + inquiry_no; invalid → errors;
  honeypot filled → silent drop; throttle enforced.
- UTM/referrer persisted.
- Track: correct inquiry_no+phone → status timeline; wrong combo → generic
  failure; rate limited.
- Campus visit: valid slot → requested; past/full slot → rejected.
- Inquiry status transitions: allowed map enforced; each writes activity +
  audit log; terminal states immutable.
- Contact form still works (regression).

## Security

- XSS payloads in CMS body sanitized on render.
- Private file_upload not reachable via public media route.
- CSRF missing token → 419 on all public POSTs.
- Cross-institution isolation (when second institution seeded).
- No student/parent PII on any public page (assert absence of phone/DOB
  fields in rendered HTML for seeded records).

## Performance

- Homepage query count bounded (assert via DB::listen count < N).
- N+1 check on program/campus listings (eager load asserts).
- Pagination caps respected.

## Accessibility (manual checklist → documented)

Keyboard nav through menu/forms, focus visible, aria labels, alt text,
contrast, reduced-motion. Automated: assert landmark roles & labels exist
in rendered HTML.
