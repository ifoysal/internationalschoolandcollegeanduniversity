# 03 — Public UX Design Specification

## Design tokens (extend existing `site.css` palette)

```
--navy:   #102B46   primary brand / headings / footer
--teal:   #147D83   secondary accent / links-hover
--gold:   #E5B65C   CTA accent (buttons, badges, highlights)
--bg:     #F3F6F9   page background
--surface:#FFFFFF   cards
--ink:    #182433   body text
--muted:  #64748B   secondary text
```

Typography: English — Inter (system fallback stack if self-hosting is
impractical; no webfont CDN dependency required — use `font-display:swap`
self-hosted woff2 or system stack). Bangla — **Hind Siliguri** or Noto Sans
Bengali, self-hosted, `lang="bn"` correct shaping, line-height ≥1.7 for BN.

## Layout system

- `layouts/public.blade.php` (rebuilt): skip-link, announcement strip
  (CMS-driven, dismissible), utility bar (locale, login links, search,
  Apply CTA), sticky main nav (CMS menu + fallback), mobile offcanvas nav,
  breadcrumb slot, footer (CMS columns + legal links).
- `layouts/public-minimal.blade.php` for forms/tracking (reduced chrome).
- Blade components under `resources/views/components/public/`:
  `announcement-strip`, `hero`, `program-card`, `campus-card`, `level-card`,
  `faculty-card`, `news-card`, `notice-card`, `event-card`, `gallery-grid`,
  `inquiry-form`, `service-card`, `breadcrumb`, `cta-band`, `empty-state`.

## Homepage section order (CMS-driven `cms_homepage_sections`)

announcement strip → hero → admission campaign → quick services →
institution intro → education levels → programs → why-us → leadership
message → campuses/facilities → curriculum → faculty highlights →
scholarship → achievements → student life → research (if enabled) →
admission process → events → news → notices → gallery → resources →
visit CTA → inquiry CTA → footer.

Each section: type, EN/BN title+subtitle+body, data source binding, order,
visibility window, audience/campus/level scope. **No arbitrary HTML/JS** —
rich text sanitized (HTMLPurifier-style allowlist implemented in a
`SanitizesHtml` concern; no new composer deps unless justified).

## Key page patterns

- **Program detail:** hero band (name, code, level, campus chips) → overview →
  outcomes → structure (subjects/credits) → requirements → assessment →
  careers → fees/scholarship → related programs → FAQs → sticky Apply/Inquiry
  CTA. Bilingual toggle per content block.
- **Campus detail:** photo header → facts (type, address, map link, hours,
  contacts) → academics offered → facilities grid → gallery → visit-booking
  card → campus admission contact.
- **Admission session:** deadline countdown banner → eligibility → process
  steps → documents → fees → programs available → Apply CTA → FAQ.
- **Inquiry/application:** single-column form, EN/BN toggle, inline
  validation, progress indicator for multi-step application, honeypot +
  throttle.
- **Service directory:** cards grouped by audience (Student/Parent/Staff),
  "Login required" badges, only links to existing routes rendered active.

## Responsive & accessibility

Mobile-first Bootstrap grid; offcanvas nav; ≥44px touch targets; tables →
cards on mobile. WCAG 2.2 AA: semantic landmarks, visible focus, labelled
controls, `aria-live` for form errors, alt text required on all CMS media,
reduced-motion respected, color contrast ≥4.5:1 for body text.

## Motion

Subtle only: fade-up on scroll (IntersectionObserver, disabled under
`prefers-reduced-motion`), hero Ken Burns disabled on mobile. No carousels
for essential content.
