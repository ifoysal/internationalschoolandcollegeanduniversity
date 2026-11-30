# 11 — Portal Implementation Status

Status: **Living document** — update at the end of every phase. Legend: ✅ done · 🟡 partial · ⬜ not started · 🚫 out of scope/deferred.

## Phase 0 — Audit ✅ (this folder)

- Repo audited; verification commands run; findings in `00-EXISTING-PORTAL-AUDIT.md`.
- 59/59 tests pass; composer.json valid; Laravel 13.44.1 / PHP 8.3.14.
- **Blocker found**: migrations 154–159 pending — run `php artisan migrate` before Phase-4 student/admission/enrollment work.

## Phase 1 — Portal architecture (next)

| Item | Status | Notes |
|---|---|---|
| Run pending migrations 154–159 | ⬜ | prerequisite |
| Role catalog finalized + seeded (30+ roles) | ⬜ | doc 03 baseline |
| Permission catalog extended per module | ⬜ | incremental per phase |
| `portal.context` middleware + session context | ⬜ | |
| Role switcher + `/portal/select`, `/portal/switch` | ⬜ | audit `auth.role_switch` |
| Campus/department context switcher | ⬜ | dept scope service new |
| `user_department_assignments` + dept FK fix | ⬜ | migration 000160+ |
| `employee_profiles` table/model | ⬜ | |
| Fix `syncRoles` → ends_on revocation; restrict super_admin grant | ⬜ | security S1 |
| Fix `UserController::index` scope-in-query | ⬜ | security S3 |
| `hasPermission` memoization | ⬜ | S4 |
| Navigation registry (config-first) + `PortalNavigation` service | ⬜ | |
| Portal layout shell + shared components | ⬜ | Phase 2 really |
| Password reset routes (broker exists) | ⬜ | S8 |
| Populate `user_sessions`; session revoke UI | ⬜ | S7 |
| OTP/`user_verifications` service | ⬜ deferred | needs provider decision |
| 2FA | 🚫 deferred | schema ready |

## Phase 2 — Shared design system ⬜

portal.css tokens, `layouts/portal*`, sidebar/topbar/drawer, components (stat-card, data-table, filter-bar, badges, empty/error states), portal-chart.js, bn lang files for auth/validation/portal.

## Phase 3 — Auth & access ⬜

portal login entry points (aliases to shared login w/ intended-redirect), role resolution, default portal, policies for Student/Guardian/Enrollment/etc., scope middleware.

## Phase 4 — Executive portals ⬜

institution, campus, principal, vice-principal, registrar workspace, academic admin, hod, (vc/director conditional).

## Phase 5 — Academic & admission portals ⬜

admission officer/manager, teacher, faculty, exam controller/officer, result processing — **depends on attendance/exam/results modules being built** (currently no schema).

## Phase 6 — Finance & HR portals ⬜

accounts/accountant/cashier/finance controller, hr manager/officer, payroll — **depends on finance+HR modules (no schema yet)**.

## Phase 7 — Student & family portals ⬜

student, parent/guardian, (alumni optional) — needs student↔user linking workflow + guardian account provisioning.

## Phase 8 — Service portals ⬜

library, transport/driver, hostel/warden, reception, inventory/store/procurement, support — **each needs its module schema first**.

## Phase 9 — Common features ⬜

notification center, global search, task center, approval center (workflow engine), calendar UI, profile/security center, preferences.

## Phase 10 — Security & testing ⬜

Full matrix in doc 10; target: all critical tests green.

## Phase 11 — Production release ⬜

Deployment, queue workers, backups, monitoring, UAT.

## Key risks / dependencies

1. **Module-first reality**: portals 5–8 cannot be "real" until their business modules (attendance, exams, finance, HR, library, transport, hostel, inventory, support) are built — the master prompt's portal specs assume these exist. Recommend interleaving: build module schema+CRUD inside each portal phase rather than a separate "modules" phase.
2. **Pending migrations** block Phase-4 student-facing work.
3. **Role-switcher semantics** must be documented for users: permissions union across roles; switcher sets workspace context.
4. **DB-driven nav/widgets deferred** — config-first keeps auth-critical nav out of CMS risk.
