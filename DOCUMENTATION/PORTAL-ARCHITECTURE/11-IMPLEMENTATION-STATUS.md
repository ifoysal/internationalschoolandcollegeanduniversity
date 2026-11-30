# 11 — Portal Implementation Status

Status: **Living document** — update at the end of every phase. Legend: ✅ done · 🟡 partial · ⬜ not started · 🚫 out of scope/deferred.

## Phase 0 — Audit ✅ (this folder)

- Repo audited; verification commands run; findings in `00-EXISTING-PORTAL-AUDIT.md`.
- ~~59/59 tests~~ → suite now **167/167 passing** after Phase-1 work below.
- ~~Migrations 154–159 pending~~ → **all 60 migrations Ran** (verified 2026-11-30).

## Phase 1 — Portal architecture ✅ (core complete; formal Policies deferred per module)

| Item | Status | Notes |
|---|---|---|
| Run pending migrations 154–159 | ✅ | all Ran; student/admission/enrollment tables exist |
| `portal.context` middleware + session context | ✅ | `App\Http\Middleware\PortalContext` + `PortalContextService`; session keys `portal.user_role_id/campus_id/department_id`; self-healing stale values |
| Role switcher + `/portal`, `/portal/switch` | ✅ | `PortalController`; multi-grant picker view `portal/select`; audited `auth.role_switch`; session regenerated on switch |
| Campus switcher + `/portal/campus` | ✅ | validated via `CampusScopeService::canAccess`; audited `auth.campus_switch` |
| Default portal resolution | ✅ | `PortalResolver` + `config/portal.php` `role_dashboards`; `/dashboard` redirects admin-family roles to `admin.dashboard` |
| Navigation registry (config-first) | ✅ | `config/portal.php` portals+menus; `App\Support\PortalNavigation` filters by permission + `Route::has`; admin + self portals defined |
| Portal layout shell | ✅ | `layouts/app.blade.php` rewritten: off-canvas sidebar, topbar (role/campus chips, switcher, profile menu), footer, flash/errors; `portal.css` styles merged into `app.css` |
| Bilingual portal labels | 🟡 | `lang/en/portal.php` + `lang/bn/portal.php` for shell/select/auth; admin page content still English-only |
| Fix `syncRoles` → ends_on revocation | ✅ | grants expire/revive instead of delete; `users.update` audit now includes role keys |
| Restrict admin-role grants | ✅ | `institution_admin` needs unrestricted grantor; `super_admin` additionally needs actor super_admin |
| Fix `UserController::index` scope-in-query | ✅ | campus filter moved into SQL (pagination correct) |
| `hasPermission`/`hasRole` N+1 | ✅ | resolved via `loadMissing('userRoles.role.permissions')` relation cache; `flushAuthzCache()` after grant mutation |
| `User::roles()` active-window filter | ✅ | expired grants no longer shown as current roles |
| `UserRequest` ≥1 identifier | ✅ | `required_without` on create + `after()` guard on update |
| Password reset routes | ✅ | `/forgot-password`, `/reset-password/{token}` + views; broker was already configured |
| Populate `user_sessions` | 🟡 | written on login; **logout revokes ALL active rows for the user** (documented simplification — session-id matching unreliable across session regenerations; enforcement middleware still pending) |
| OTP/`user_verifications` service | ⬜ deferred | needs provider decision |
| 2FA | 🚫 deferred | schema ready |
| Department scope (`user_department_assignments`, dept FK) | ✅ | migration `000160_portal_identity_tables` (user_department_assignments + `user_roles.department_id` FK→departments); `DepartmentScopeService` (explicit grants → else inherit campus scope); wired into `PortalContextService` dept resolution |
| `employee_profiles` table/model | ✅ via `employees` | parallel work landed canonical `employees`+`designations` (migration 000175); duplicate `employee_profiles` dropped (migration 000179) |
| Role catalog (~35 roles) | ✅ | `RoleSeeder` extended to 43 system roles with baseline permission bundles; re-seeded in dev DB |
| Role→dashboard/portal mapping | ✅ | `config/portal.php` `role_dashboards` + admin portal `roles` extended for academic/executive/admission/exam roles |
| DepartmentScope tests | ✅ | `tests/Feature/DepartmentScopeTest.php` — 6 tests |
| Policies for Student/Guardian/etc. | 🟡 partial | StudentController/EnrollmentController enforce campus scope via `authorizeStudent`/`assertCampusAllowed` helpers (not formal Policies); formal Policies per module phase |
| Self-service portal (`/me`) | ✅ v1 | `SelfServiceService` aggregates students (`students.user_id`), children (`guardians.user_id` → verified `student_guardians`), employee profile + active teaching assignments (`employees.user_id` → `teacher_assignments`), recent leave; `self/dashboard` view + `self/partials/student-card`; `role_dashboards` maps student/parent/teacher/staff/alumni → `self.dashboard` |
| Admin dashboard (real KPIs) | ✅ | `AdminDashboardService` (campus-scoped KPIs: campuses/active students/employees/published announcements, pending admissions+leave attention items, recent audit activity, permission-gated quick actions) + `admin/dashboard.blade.php`; bilingual `portal.dashboard.*` strings |
| `user_sessions` enforcement | ✅ | `EnsureSessionActive` middleware (`session.active`) on the auth group: rejects revoked/missing registry rows via per-login `login_token`, throttled `last_activity_at` updates; password change revokes all other sessions |
| Account provisioning | ✅ | `AccountProvisioningService` (find-or-create user by phone/email, temp password + `must_change_password`, role grant, `students.user_id`/`guardians.user_id` link); admin UI on student show page; audited `student.portal_account` / `student.guardian_portal_account` |
| Result card (self) | ✅ | `GET /me/results/{candidate}` — subject-wise marks/letter/grade point/pass-fail; gated by `result_publications.published_at` and ownership (own student or verified guardian via `visibleStudentIds`); dashboard links only published exams |
| Self-service leave apply | ✅ | `POST /me/leave` (`self.leave.store`, `permission:leave.apply`) — employee-scoped application, campus-validated leave type, audited `leave.apply`; apply form on `/me` dashboard |
| Semester results (self) | ✅ | Latest `semester_results` row per enrollment (term name, CGPA, standing) shown in student-card enrollments table |
| OTP second factor | ✅ | `users.otp_enabled`/`otp_channel` + `OtpService` (hashed 6-digit codes in `user_verifications`, 10-min TTL, single-use, resend invalidates prior) + `OtpCodeNotification` (mail); login diverts to `otp.verify` guest flow (`OtpController`, per-user+IP throttle, `otp_pending` login-history status); `/security` page toggles OTP behind password confirmation, audited `auth.otp_enabled/disabled`; email channel only (SMS deferred) |
| Admin session revocation | ✅ | User show page "Active sessions" card (`users.manage` gated): per-session revoke + revoke-all; routes `admin.users.sessions.revoke{,-all}`; `EnsureSessionActive` enforces revocation on next request; audited `users.session_revoked`/`users.sessions_revoked_all`; cross-user session IDs 404 |
| Coursework (self) | ✅ | Student/parent cards show homework + published/closed assignments for enrolled sections, with the student's own submission status/marks (`mySubmission` resolved via enrollment↔section match); drafts hidden; bilingual `portal.self.coursework.*` |
| Fees & payments (self) | ✅ | Student/parent cards show issued/partial/paid invoices (items, totals, paid, balance in poisha via `App\Support\Money::format`) + verified payments allocated to them (receipt no, invoice, method, amount); draft/cancelled/void invoices and non-verified payments hidden |
| Finance admin module | ✅ (parallel workstream) | Fee types/categories, fee structures+items, student fee assignments/adjustments, invoices (issue/cancel), payments (record/allocate/journal posting, advances to account 2200); routes gated by `fees.*`/`invoices.*`/`payments.*` permissions |
| Finance/HR portal access | ✅ | Finance nav group (fee types/structures/assignments, invoices, payments) in `config/portal.php`; `finance_controller`/`accountant`/`cashier`/`hr_manager`/`hr_officer` added to admin portal roles + `role_dashboards`; RoleSeeder bundles updated with `fees.*`/`invoices.*`/`payments.*` keys; PermissionSeeder+RoleSeeder re-run on dev DB |
| Payslips (self) | ✅ | Employee card shows `approved`/`paid` `payroll_items` (period name, component breakdown, gross/deduction/net via `Money::format`, status, payment date+method); `calculated` items hidden; relations added: `PayrollItem::salaryPayments`, `PayrollItemComponent::component`, `SalaryPayment::payrollItem/method` |
| Payroll admin + finance reports | ✅ (parallel workstream) | `admin.payroll.*` (periods, generate, recalculate, approve, pay, show) gated by `payroll.view/manage`; journals + trial-balance/ledger/cashbook reports under `accounts.view`; JournalService double-entry |
| Payroll/accounts portal access | ✅ | Finance nav += Journals (children: trial balance, ledger, cashbook) + Payroll + Chart of Accounts/Expenses/Income (`accounts.*`) + Scholarships (`fees.view`); `payroll_officer` added to admin portal + dashboards; RoleSeeder: `payroll.*` → hr_manager/hr_officer/payroll_officer, `accounts.*` → finance roles |
| Library (self) | ✅ | Student cards + staff section show active library memberships' circulation: issued books (due date, overdue badge), pending reservations, unpaid fines (৳); memberships resolved via `student_id`/`user_id` with active+unexpired filter; `libraryForMemberships` shared loader |
| Documents (self) | ✅ | Student cards list `student_documents` (type, filename, verified badge); staff card lists `employee_documents` (title/type, expiry); downloads via `GET /me/documents/{student,employee}/{id}` scoped by `visibleStudentIds` / own `employee.user_id`, served from `FileUpload.disk` |
| Transport (admin + self) | ✅ | Admin nav already covered vehicles/drivers/routes/allocations (`transport.*`); `librarian`/`library_assistant`/`transport_manager`/`transport_officer` granted `library.*`/`transport.*` bundles, added to admin portal roles + dashboards; student cards show active `student_transport_allocations` (route, stop, vehicle) |
| Hostel (roles + self) | ✅ | Deduped `PermissionSeeder` hostel block (`hostel.services` canonical); `hostel_manager`/`warden` granted `hostel.*` bundles + admin portal membership; student cards show active `hostel_allocations` (hostel, room, bed, monthly fee); admin routes pending (nav items auto-hide via `Route::has`) |
| Admin nav completeness | ✅ | `config/portal.php` covers all admin modules incl. parallel-work additions: Operations (routines/attendance/exams/attendance-devices), Library group (books/members/issues/reservations/fines/masters), Finance (fees/invoices/payments/journals/reports/accounts/expenses/income/payroll/scholarships), CMS items, homework/assignments. Verified: every parameterless `*.index` admin route resolves to a nav item |
| Notification center / global search / tasks | ⬜ | Phase 9 |

### Phase-1 test additions

`tests/Feature/PortalContextTest.php` — 11 tests: session record/revoke, admin dashboard redirect, portal select visibility (expired grant hidden), role switch + audit + foreign-grant 403, campus switch allow/deny + audit, expired grant inactivity, full password-reset flow.
`tests/Feature/DepartmentScopeTest.php` — 6 tests: unrestricted/explicit/inherited/empty dept scope, assignment windows, context resolution.
`tests/Feature/AdminDashboardTest.php` — 3 tests: KPI rendering, campus-scoped counts isolation, permission-filtered quick actions.
`tests/Feature/SelfServiceTest.php` — 5 tests: student academics/attendance/results, verified-children-only parent view, teacher assignments, empty state, student-role dashboard redirect.
`tests/Feature/SessionEnforcementTest.php` — 5 tests: active/revoked/deleted session rows, password-change revokes other sessions only, token-less sessions allowed.
`tests/Feature/PortalProvisioningTest.php` — 6 tests: student account creation + role + audit, idempotency, guardian parent-role provisioning, unlinked-guardian 404, link-existing-user, identifier required.
Self-service leave apply covered in `SelfServiceTest` (+2 tests: apply flow, permission/employee guards).

### Concurrency note

A parallel workstream landed CMS (migrations 161–174), teaching/attendance/exam-result (175–176), admission-inquiry and campus-visit (177–178) modules plus ~50 new models and ~21 new permissions (`teaching.*`, `attendance.*`, `exams.*`, `marks.*`, `results.*`, `leave.*`, `employees.*`, `website.*`) during Phase 1. RoleSeeder bundles were reconciled against the expanded permission catalog; finance/HR/service role bundles remain minimal until their modules ship.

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
