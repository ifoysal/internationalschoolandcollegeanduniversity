# 02 — Portal Information Architecture

Status: **Proposed**. Defines the portal catalog, grouping, and shared-vs-dedicated boundaries.

## 1. Design principle

One codebase, one identity, one design system. A "portal" = **route prefix + layout variant + navigation registry + dashboard widget set + permission set**, all resolved from the user's roles. No per-job-title codebases; job titles map to roles; roles map to permission bundles.

## 2. Portal catalog (route prefix → audience)

| # | Portal | Prefix | Primary roles | Status today |
|---|---|---|---|---|
| A1 | Super Admin | `/admin` (existing; consider `/super-admin` alias later) | super_admin | 🟡 exists, needs nav shell |
| A2 | Institution Admin | `/institution` | institution_admin | ⬜ new (reuse admin views initially) |
| A3 | Campus Admin | `/campus` | campus_admin | ⬜ new |
| A4 | Board/Chairman | `/board` | board_member (optional, read-mostly) | ⬜ optional |
| A5 | Principal | `/principal` | principal | ⬜ |
| A6 | Vice Principal | `/vice-principal` | vice_principal | ⬜ |
| A7 | Vice Chancellor | `/vice-chancellor` | vice_chancellor (university only) | ⬜ conditional |
| A8 | Registrar | `/registrar` | registrar | 🟡 role+perms exist; portal views new |
| A9 | Director / Academic Director | `/director` | director | ⬜ |
| A10 | Head of Department | `/hod` | hod | ⬜ |
| A11 | Academic Admin | `/academic` | academic_admin | ⬜ |
| B1 | Admission Officer | `/admission` | admission_officer | 🟡 admin admission CRUD exists; dedicated workspace new |
| B2 | Admission Manager | `/admission/manage` | admission_manager | ⬜ |
| B3 | Academic Coordinator | `/academic/coordination` | academic_admin/teacher overlay | ⬜ |
| B4 | Exam Controller | `/examination` | exam_controller | ⬜ (module not built) |
| B5 | Exam Officer | `/examination/ops` | exam_officer | ⬜ |
| B6 | Result Processing | `/results` | result_processor | ⬜ |
| B7 | Teacher | `/teacher` | teacher (+class_teacher overlay) | ⬜ |
| B8 | Faculty | `/faculty` | teacher @ university level (same role, conditional nav) | ⬜ |
| B9 | Department Coordinator | `/department` | hod/academic_admin | ⬜ |
| C1 | Accounts Manager | `/accounts` | accounts_admin | 🟡 role exists, no finance module |
| C2 | Accountant | `/accountant` | accountant | ⬜ |
| C3 | Cashier | `/cashier` | cashier | ⬜ |
| C4 | Finance Controller | `/finance` | finance_controller | ⬜ |
| C5 | HR Manager | `/hr` | hr_manager | ⬜ |
| C6 | HR Officer | `/hr/officer` | hr_officer | ⬜ |
| C7 | Payroll Officer | `/payroll` | payroll_officer | ⬜ |
| D1 | Student | `/student` | student | ⬜ |
| D2 | Parent | `/parent` | parent | ⬜ |
| D3 | Guardian | `/guardian` | parent (guardian variant = same portal, relationship-scoped) | ⬜ merge w/ D2 |
| D4 | Alumni | `/alumni` | alumni (optional) | ⬜ optional |
| E1 | Librarian | `/library` | librarian | ⬜ |
| E2 | Library Assistant | `/library/assistant` | library_assistant | ⬜ |
| E3 | Transport Manager | `/transport` | transport_manager | ⬜ |
| E4 | Transport Officer | `/transport/ops` | transport_officer | ⬜ |
| E5 | Driver | `/driver` | driver | ⬜ mobile-first |
| E6 | Hostel Manager | `/hostel` | hostel_manager | ⬜ |
| E7 | Warden | `/hostel/warden` | warden | ⬜ |
| E8 | Reception | `/reception` | receptionist | ⬜ |
| E9 | Inventory Manager | `/inventory` | inventory_manager | ⬜ |
| E10 | Storekeeper | `/store` | storekeeper | ⬜ |
| E11 | Procurement Officer | `/procurement` | procurement_officer | ⬜ |
| E12 | Support/Helpdesk | `/support` | support_agent (+ all users as requesters) | ⬜ |
| F1 | Staff self-service | `/staff` | staff + any employee role | ⬜ |
| F2 | Auditor | `/auditor` | auditor (read-only) | ⬜ optional |
| F3 | External Examiner | `/examiner` | external_examiner (optional) | ⬜ optional |

## 3. Portal families (shared layouts)

To avoid 30 bespoke layouts, group portals into **layout families**:

| Family | Layout | Portals |
|---|---|---|
| Executive | `layouts.portal.admin` (dense tables, wide) | super_admin, institution, campus, board, VC, director |
| Academic | `layouts.portal.academic` | principal, VP, registrar, academic, hod, teacher, faculty, exam, results, admission |
| Finance/HR | `layouts.portal.finance` | accounts, accountant, cashier, finance, hr, payroll |
| Personal/self-service | `layouts.portal.personal` (simpler, mobile-friendly) | student, parent/guardian, alumni, staff, driver, warden, receptionist |
| Operations | `layouts.portal.ops` | library, transport, hostel, inventory, store, procurement, support |

All extend one `layouts.portal` shell: sidebar + topbar + breadcrumb + notification center + role/campus switcher + profile menu.

## 4. Navigation architecture

- DB-driven registry: `navigation_menus` + `navigation_items` (menu_key, parent_key, label_en, label_bn, icon, route_name, permission_key, role_keys JSON or pivot, campus_scope_flag, department_scope_flag, sort_order, is_active, feature_flag).
- Fallback: `config/portal-navigation.php` per portal until DB menus are warranted — **decide in Phase 1**; recommend config-first (no CMS dependency for auth-critical nav), DB override later.
- `PortalNavigation` service resolves items per request: permission check (`User::hasPermission`), role visibility, active-state via `request()->routeIs()`, campus/department flags.
- Hidden menu ≠ security: every route independently enforces `permission:` + scope middleware.

## 5. Dashboard engine

- `dashboard_widgets` registry (widget_key, supported_roles, required_permission, data_source service, scope dims, sort, cache_ttl) + per-portal default layout config.
- Widgets render real queries only; widget resolution re-checks permission — a widget can never widen access.
- Start config-driven (`config/dashboard-widgets.php`); user rearrangement deferred (Phase 9+, optional).

## 6. Cross-portal flows

- **Admission → Student → Enrollment → Exam → Result → Transcript/Certificate** is the spine; finance (invoices/payments) and services (library/transport/hostel) attach peripherally.
- Parent/Student portals are read-mostly + self-service requests (fee view, admit card download, support ticket, leave request for staff).
- All portals share: notifications, global search (scope-limited), profile/security, calendar, help.

## 7. Bangla/English

- Every nav label, page title, form label, validation message, status badge has `en` + `bn`. Extend `lang/bn/` beyond `site.php` (auth, validation, portal namespaces). DB stores canonical English + `name_bn` fields where bilingual entities exist.
