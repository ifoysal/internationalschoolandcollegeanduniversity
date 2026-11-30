# 05 — Public Database ERD (conceptual — migrations follow approval)

Existing tables reused as-is: `institutions`, `campuses`, `buildings`,
`rooms`, `education_levels`, `faculties`, `departments`, `programs`,
`classes`, `sections`, `subjects`, `curricula`, `curriculum_versions`,
`academic_years`, `academic_terms`, `academic_calendar_events`,
`announcements`, `contact_messages`, `file_uploads`.

## New tables (all ULID PK, institution_id FK, bilingual cols, status,
published_at/expires_at, seo fields, softDeletes unless noted)

```
cms_pages ────────────── id, institution_id, type, parent_id→cms_pages,
                        slug, title_en/bn, excerpt_en/bn, body_en/bn,
                        template, status, published_at, expires_at,
                        campus_id?, education_level_id?, sort_order,
                        seo_title_en/bn, seo_description_en/bn,
                        og_image_id→cms_media, created_by, approved_by

cms_menus ────────────── id, institution_id, location(header|footer|
                        utility|mobile), name, is_active
cms_menu_items ───────── id, menu_id→cms_menus, parent_id→self,
                        label_en/bn, link_type(route|url|content),
                        route_name?, url?, cms_page_id?, target,
                        is_visible, sort_order, starts_at, ends_at

cms_homepage_sections ── id, institution_id, type, sort_order,
                        title_en/bn, subtitle_en/bn, body_en/bn,
                        data_source, data_config(json-safe scalars only),
                        image_id→cms_media, cta_label_en/bn, cta_url,
                        is_visible, starts_at, ends_at,
                        campus_id?, education_level_id?, audience

cms_banners ──────────── id, institution_id, placement(hero|campaign|
                        strip), title_en/bn, subtitle_en/bn, body_en/bn,
                        image_desktop_id→cms_media, image_mobile_id→cms_media,
                        cta_label_en/bn, cta_url, alt_en/bn,
                        sort_order, is_visible, starts_at, ends_at,
                        campus_id?, education_level_id?

cms_media ────────────── id, institution_id, file_upload_id→file_uploads,
                        kind(image|document|video), disk, path,
                        original_name, mime_type, size_bytes,
                        width, height, alt_en/bn, caption_en/bn,
                        credit, visibility(public|private),
                        usage_count, created_by

cms_galleries ────────── id, institution_id, title_en/bn, slug,
                        description_en/bn, cover_id→cms_media, status
cms_gallery_items ────── id, gallery_id→cms_galleries, media_id→cms_media,
                        sort_order, caption_en/bn

cms_documents ────────── id, institution_id, title_en/bn, slug,
                        description_en/bn, category, media_id→cms_media,
                        audience(all|student|parent|staff),
                        campus_id?, education_level_id?,
                        status, published_at, expires_at, download_count

cms_faqs ─────────────── id, institution_id, scope_type(page|program|
                        campus|admission|global), scope_id(char26)?,
                        question_en/bn, answer_en/bn, sort_order,
                        is_visible, status

cms_testimonials ─────── id, institution_id, person_name, role,
                        quote_en/bn, photo_id→cms_media, is_verified,
                        status, published_at

cms_leadership_messages ─ id, institution_id, person_name,
                        designation_en/bn, photo_id→cms_media,
                        intro_en/bn, message_en/bn, person_user_id?,
                        status, published_at, expires_at

cms_content_revisions ── id, revisionable_type, revisionable_id,
                        version_no, snapshot(json), editor_id, reason,
                        created_at (no updated_at)

cms_publication_approvals ─ id, approvable_type, approvable_id,
                        requested_by, approved_by?, decision, note,
                        decided_at?

cms_redirects ────────── id, institution_id, from_path (unique),
                        to_path/route_name, status_code(301|302|410),
                        is_active, hits

admission_sessions ───── id, institution_id, campus_id?,
                        education_level_id, curriculum_version_id?,
                        name_en/bn, slug, opens_on, closes_on,
                        eligibility_en/bn, procedure_en/bn,
                        app_fee_poisha?, contact_note_en/bn,
                        status(planned|open|closed|archived)
                        pivot: admission_session_program (session_id, program_id)

admission_inquiries ──── id, institution_id, inquiry_no (unique seq),
                        applicant_name, guardian_name?, phone, email?,
                        education_level_id?, program_id?, campus_id?,
                        curriculum_version_id?, current_institution?,
                        preferred_contact, message?, locale,
                        lead_source, utm_source/medium/campaign,
                        referring_page, consent_contact,
                        status(new|contacted|follow_up|counseling|
                               application_started|application_submitted|
                               qualified|admitted|rejected|
                               not_interested|closed),
                        assigned_to?, follow_up_on?, converted_user_id?,
                        timestamps, softDeletes
                        + inquiry_activities (id, inquiry_id, actor_id,
                          type, body, created_at) — append-only

campus_visit_requests ── id, institution_id, campus_id, name, phone,
                        email?, preferred_date, preferred_slot,
                        party_size?, message?, status(requested|
                        confirmed|rescheduled|rejected|completed),
                        handled_by?, handled_at?, admin_note?,
                        timestamps

student_services ─────── id, institution_id, title_en/bn,
                        description_en/bn, category, audience
                        (student|parent|staff), portal_route?,
                        requires_auth bool, is_active, sort_order,
                        campus_id?, education_level_id?
                        (portal_route validated against existing routes;
                         inactive until portal ships)

admission_applications ── FUTURE (ERP Phase 4) — public side stores only
                        inquiry_no + secure tracking token reference;
                        do NOT create a parallel application table now.
```

## Key relationships

- `cms_pages.parent_id` → nested About/Admissions trees.
- `cms_menu_items` → polymorphic-ish link to route_name / url / cms_page.
- `cms_homepage_sections.data_source` joins live academic tables at render
  (programs, campuses, levels, announcements, events) — never duplicated
  content.
- `admission_inquiries` → future `students`/`applications` via
  `converted_user_id`/`application_id` nullable FKs added in Phase 4.
- All public FKs use `nullOnDelete` for scope columns; cascade only within
  CMS-owned children (items, revisions).

## Indexes

- Every `slug` unique per institution+type; `(institution_id,status,
  published_at)` composites on all publishable tables; `inquiry_no` unique;
  `from_path` unique on redirects; search: FULLTEXT or indexed LIKE on
  title_en/title_bn/body for cms_pages/news/announcements (decide MySQL
  FULLTEXT vs simple LIKE at implementation; test on SQLite).
