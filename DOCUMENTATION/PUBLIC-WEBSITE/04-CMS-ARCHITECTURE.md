# 04 — CMS Architecture

## Decision: extend, don't fork

Existing `announcements` and `contact_messages` stay as operational tables.
CMS adds new tables for pages/menus/sections/media/etc. `announcements` gains
public-content fields (slug, excerpt, image, seo) rather than being merged —
it is already wired to admin CRUD and campus/year scoping.

## Content model

All CMS entities: ULID PK, `institution_id` FK, bilingual `*_en`/`*_bn`
columns (consistent with existing convention — no JSON translation blobs),
`status` enum-backed (draft/pending_review/approved/scheduled/published/
archived/rejected), `published_at`/`expires_at`, `slug` (unique per type),
`seo_title`/`seo_description` (+`_bn`), `created_by`/`approved_by`,
timestamps + softDeletes, `cms_content_revisions` for history.

### Tables (new migrations — one table per file)

| Table | Purpose |
| --- | --- |
| `cms_pages` | Pages & landing pages (type: page/about/admission/policy/student-life/research/service) |
| `cms_menus` + `cms_menu_items` | Header/footer/utility/mobile menus, nested, ordered, visibility rules |
| `cms_homepage_sections` (+ `_translations` NOT needed — use _en/_bn cols) | Section-based homepage builder |
| `cms_banners` | Hero slides & campaign banners |
| `cms_media` | Media library metadata (disk/path/mime/dims/alt/caption/credit/usage) |
| `cms_galleries` + `cms_gallery_items` | Albums & photos |
| `cms_documents` | Public downloads (prospectus, forms, policies) — approved-only |
| `cms_faqs` | FAQ entries (polymorphic-ish: page/program/campus scope cols) |
| `cms_testimonials` | Optional, only with verified source |
| `cms_leadership_messages` | Leader profile + message + page link |
| `cms_content_revisions` | Version history + restore |
| `cms_publication_approvals` | Approval workflow records |
| `cms_redirects` | 301 management |
| `seo_metadata` handled via columns on each entity | — |

### Publishing workflow

`draft → pending_review → approved → scheduled → published → archived`
(+`rejected`). Roles via existing RBAC: new permissions `website.*` (see
master prompt §25). `published_at`/`expires_at` windows enforced in a
`PublishedScope` trait. Revisions snapshot row JSON before each update;
restore creates new revision.

### Homepage builder

`cms_homepage_sections`: `type` (enum), `data_source` (none/programs/
campuses/levels/news/notices/events/announcements/manual), EN/BN content
cols, `sort_order`, `is_visible`, `starts_at`/`ends_at`, `campus_id`/
`education_level_id` scope, `audience`. Renderer maps type → Blade
component; unknown types fall back safely.

### Menu builder

`cms_menus` (location: header/footer/utility/mobile) → `cms_menu_items`
(parent_id self-FK, label_en/bn, url OR route_name, external flag,
`target`, `is_visible`, `sort_order`, visibility JSON-lite cols for
level/campus). Validation: internal URLs must resolve to existing named
routes; broken links flagged in admin.

### Media library

`cms_media` references `file_uploads` storage patterns but public-visibility
flag; images validated (mime, size, dimensions), thumbnails via GD/Imagick
(deliver WebP where supported), alt/caption/credit required for publish.
Private `file_uploads` never exposed publicly.

## Admin screens (Phase 3+)

Under `/admin/website/*`: dashboard, pages, menus, homepage sections,
banners, news, notices(→announcements), events, programs content, campus
content, leadership, gallery, media, documents, FAQs, testimonials,
redirects, SEO, approvals, revisions, settings, inquiries, visits.
Each gated by `website.*` permissions; Policies enforce institution scope.
