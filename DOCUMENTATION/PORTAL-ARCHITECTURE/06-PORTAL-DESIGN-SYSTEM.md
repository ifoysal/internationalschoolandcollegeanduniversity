# 06 — Portal Design System

Status: **Proposed**. Extends existing Bootstrap 5 + vendored assets + `public/css/site.css` language. No Node/Vite/Tailwind — custom CSS only.

## 1. Visual direction

Premium enterprise education ERP — clean, dense-but-breathable, institutional. One design language across all portals; differentiation comes from navigation, widgets, and data — not color themes.

## 2. Color tokens (`public/css/portal.css` — new)

```css
:root {
  --erp-navy:   #102B46;  /* primary */
  --erp-teal:   #147D83;  /* secondary */
  --erp-gold:   #E5B65C;  /* accent */
  --erp-bg:     #F4F6F9;
  --erp-surface:#FFFFFF;
  --erp-text:   #182433;
  --erp-text-2: #64748B;
  --erp-border: #E2E8F0;
  /* semantic */
  --erp-success:#16A34A; --erp-warning:#D97706;
  --erp-danger: #DC2626; --erp-info:   #0284C7;
}
```

Bootstrap 5.3 CSS variables overridden via these tokens; component classes `.erp-*` for KPI cards, badges, tables, empty states. Dark sidebar (`--erp-navy`), light content surface.

## 3. Typography

- UI: system stack (`"Segoe UI", system-ui, …`) — already the Bootstrap default; add `lang` attributes for bn (`'bn'` → `"Noto Sans Bengali", system-ui`).
- Numerals: store Western digits; render Bangla digits via presentation filter when `preferred_locale=bn` (per AGENTS.md).
- Scale: 12/13/14/16/20/24/30 — compact ERP density (13–14px body).

## 4. Shell layout (`layouts/portal.blade.php` + components)

```
┌────────────┬──────────────────────────────────────────┐
│ SIDEBAR    │ TOPBAR: toggle | breadcrumb | campus |   │
│ logo       │ role badge | search | 🔔 | ? | profile   │
│ role nav   ├──────────────────────────────────────────┤
│ (grouped)  │ PAGE HEADER: title, desc, actions         │
│            ├──────────────────────────────────────────┤
│            │ CONTENT: KPI grid → widgets → tables     │
│            ├──────────────────────────────────────────┤
│            │ FOOTER: version, copyright               │
└────────────┴──────────────────────────────────────────┘
```

Components (`resources/views/components/portal/`): `header`, `sidebar`, `mobile-nav`, `breadcrumb`, `page-header`, `role-switcher`, `campus-switcher`, `department-switcher`, `notification-center`, `profile-menu`, `stat-card`, `chart-card`, `data-table`, `filter-bar`, `approval-card`, `activity-feed`, `empty-state`, `status-badge`, `modal`, `timeline`, `progress`, `calendar`, `quick-actions`.

- Sidebar: collapsible (desktop icon-rail ↔ full), off-canvas drawer on <992px, grouped modules with Bangla labels, active state via `routeIs`.
- Topbar: mobile toggle, breadcrumb, current campus/role chips, global search (`/portal/search` scope-limited), notification bell w/ unread count, help link, profile dropdown (profile, security, logout).
- Role switcher: visible only when user has >1 active role grant; shows role name_bn/en; POSTs to `/portal/switch`.
- Campus switcher: only when >1 authorized campus; changes session context (audited).

## 5. Responsive rules

- ≥1200px: full sidebar + multi-column KPI grid (4–6 cols).
- 992–1199: icon-rail sidebar, 3-col KPIs.
- 768–991: drawer sidebar, 2-col KPIs, tables → responsive wrapper (horizontal scroll inside card, never page overflow).
- <768: off-canvas nav, single-column KPIs, tables → card list (`data-table` component supports `mobile=cards`), touch targets ≥44px. Driver/warden/student/parent portals may add bottom-nav for 4–5 high-frequency items.
- No horizontal page overflow; critical actions never hidden behind hover-only menus.

## 6. Component standards

- **KPI card**: label, value (localized digits), optional delta/icon/tone, links to filtered list.
- **Data table**: search + filters (`filter-bar`), sortable columns, pagination, row actions dropdown, bulk actions (permission-checked), empty state with CTA, responsive mode.
- **Forms**: label + required marker, hint text, inline validation (server errors via Bootstrap `is-invalid`), Bangla+English validation messages, file upload with type/size rules, save/cancel, danger-zone confirmations via modal.
- **Status badge**: PHP-enum-backed statuses → semantic colors; bilingual labels.
- **Feedback**: flash messages (success/warning/danger), toast optional, audit-visible destructive confirms.
- **Accessibility**: aria-labels on icon buttons, focus states, `prefers-reduced-motion` respected, color contrast ≥ WCAG AA for text.

## 7. Assets

- New: `public/css/portal.css` (+ optional `portal.js` for sidebar/drawer/table helpers — vanilla JS only).
- Reuse vendored Bootstrap; add no build step.
- Charts: server-rendered SVG or tiny vanilla canvas helper (`portal-chart.js`) — no chart library build; keep to bar/line/donut.
