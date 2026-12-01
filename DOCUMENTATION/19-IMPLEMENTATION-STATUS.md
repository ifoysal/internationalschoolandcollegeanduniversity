# 19 — Implementation Status

**Last updated:** 1 December 2026
**Overall:** Phase 1 in progress — core schema landed, auth/RBAC UI pending.

## Phase status

| Phase | Scope | Status |
| --- | --- | --- |
| 0 | Repository audit & architecture | ✅ Audit done; 02/03/04/06 docs created; 01,05,07–18 pending as modules land |
| 1 | Core foundation: org, identity, RBAC, audit | ✅ Schema, models, seeders, auth, throttling, forced password change, permission middleware, CampusScopeService, Campus/User policies, campus + user CRUD done; email/SMS OTP + TOTP authenticator 2FA + session/device registry UI done; dedicated portal logins deferred (single `/login` by design) |
| 2 | Public website & CMS | 🟡 Public site live: home, about, programs (list/detail), campuses, notices, contact form; announcements CMS + contact-message inbox in admin. Pages/gallery/news-detail polish pending |
| 3 | Academic & curriculum engine | ✅ Schema + models + seeders + admin CRUD complete (years/terms, faculties, departments, programs, classes, sections, subjects, shifts, curricula+subject mapping, grading scales+rules, assessment schemes+components, promotion/graduation policies, subject taxonomy/combinations, academic calendar, promotions); calendar events + combination assignment flows done |
| 4 | Admission & SIS | ✅ Schema complete (33 tables); full admission pipeline incl. merit lists + student conversion; student sub-records, transfers, enrollment subjects, course registrations + student document upload/verify/download done |
| 5 | Teacher & parent portals | ✅ Teacher portal: dashboard, notices, leave, **My Classes** (assignment-scoped roster/homework/recent sessions) + **attendance marking** (create→mark→close, scoped to the teacher's own section+subject assignments, auto-absent honors the institution setting). Parent portal: children academics/attendance/fees, notices. Student/staff self-service portals live |
| 6 | Attendance, exams, results | ✅ Schema + models + full admin pipeline: attendance sessions/corrections/employee/devices, class routines, leave, exams→marks→results→publish→corrections→semester results→transcripts |
| 7 | Fees, payments, accounting | 🟡 Schema complete; fee types/structures/assignments, invoices+payments+allocations+late fees, journals, trial balance/ledger/cashbook, COA admin, expenses/income, scholarships+applications+awards+discount rules, refunds workflow, cash/bank registers + reconciliation done; expense categories admin, online gateways pending |
| 8 | HR & payroll | ✅ Payroll periods/runs (generate→calculate→approve→pay+journal); salary structures+components CRUD, employee contracts, salary assignments, documents, exit clearances, leave balances on employee profile; employee attendance/devices done in Phase 5 |
| 9 | Library, transport, hostel, inventory | ✅ All four modules done: library (catalog/circulation/fines), transport (vehicles/drivers/routes/stops/allocations), hostel (buildings/rooms/beds/allocations/visitors/attendance/complaints), inventory (items/stock ledger, assets, suppliers, PR→PO→GRN procurement) |
| 10 | Communication, documents, notifications | 🟡 Notices+recipients, notification templates/logs, issued documents w/ verify, internal messaging, internal events+RSVP, channel log tables done; SMS/email/push provider adapters pending credentials |
| 11 | Reports & analytics | ✅ Report catalog (10 reports + CSV export + schedules) + `/admin/analytics` exec dashboard (KPIs + 6-month trend charts, campus-scoped); both under `reports.view` |
| 12 | Security, UAT, deployment | ✅ Security headers, SVG-upload fix, throttling verified, scheduled-report runner, all 10 SRS system tables (migration 191) + `data_access_logs` wired into report exports, `DOCUMENTATION/20-PRODUCTION-DEPLOYMENT.md` written; webhook/import/job consumers + provider adapters + env UAT pending |

## Implemented (verified)

- Laravel 13.44.1 skeleton on PHP 8.3.14, MySQL `institutional_erp` (utf8mb4),
  Git baseline committed.
- Migrations (all verified on MySQL + SQLite test runs):
  - `institutions`, `institution_settings`
  - `users` (ULID, phone/email login fields, 2FA, status, must_change_password)
  - `campuses`, `buildings`, `rooms`, `campus_settings`, `user_campus_assignments`
  - `user_profiles`, `roles`, `permissions`, `role_permissions` (composite PK),
    `user_roles`, `user_sessions`, `login_histories`, `user_verifications`,
    `audit_logs` (append-only, no `updated_at`), `file_uploads`
- Models for every table above; `User` rewritten for central identity with
  `hasRole`/`hasPermission`/`accessibleCampusIds` helpers.
- Seeders: `PermissionSeeder` (20 Phase-1 permissions), `RoleSeeder` (8 system
  roles), `InstitutionSeeder` (default institution, MAIN campus, super admin —
  dev credentials `admin@institutional-erp.local` / `password`,
  `must_change_password=true`).
- `UlidModel` base class; ULID PKs verified by test.
- Tests: `tests/Feature/CoreIdentityTest.php` — 6 tests covering ULID keys,
  unique phone/email, seeded RBAC, role-window expiry, campus-assignment
  uniqueness, audit-log shape.
- Auth (verified): phone-or-email + password login with RateLimiter
  throttling (5 attempts/5min), login history recording, inactive-account
  block, remember-me, logout, forced password change flow
  (`must_change_password` → `/change-password`).
- Middleware: `permission:` alias (any-of permission check via
  `User::hasPermission`, super_admin bypass), `password.changed` guard.
- Routes: `/`, `/login`, `/logout`, `/change-password`, `/dashboard`,
  `/admin/dashboard` (gated by `institution.view`).
- UI: guest + app Blade layouts, login/change-password/dashboard views,
  vendored Bootstrap 5.3.3 (`public/vendor/bootstrap/`), design tokens in
  `public/css/app.css` (navy/teal/gold/neutral palette).
- Lang: `lang:publish` done; `auth.inactive`, `passwords.changed` keys added.
- Tests: `tests/Feature/AuthFlowTest.php` — 11 tests covering guest
  redirect, email+phone login, wrong password + history, throttle lockout,
  suspended account, forced password change, logout, permission 403/200.
  **19/19 tests pass.**

- Campus administration (verified):
  - `App\Services\CampusScopeService` — unrestricted roles
    (super_admin/institution_admin with unscoped assignment) vs scoped
    (active `user_roles.campus_id` ∪ `user_campus_assignments`).
  - `App\Policies\CampusPolicy` — permission + scope on view/update/manage.
  - `App\Support\Audit` — append-only audit writer used by all mutations.
  - Routes `/admin/campuses` (index/show/create/store/edit/update),
    building & room creation under each campus; per-route permission
    middleware; Blade views with modals; audit entries on create/update.
  - `AuthorizesRequests` trait restored on base Controller.
- User administration (verified):
  - `App\Policies\UserPolicy` — permission + same-institution + scope
    (campus-scoped admins manage only users sharing their campuses;
    cannot edit own account; institution-wide admins unrestricted).
  - `/admin/users` index (search + scope-filtered), show (profile, roles,
    campus access, recent logins), create/edit (profile, roles,
    campus assignments, status, optional password reset).
  - New users get `must_change_password=true`; password change sets flag.
  - Role/campus sync is whitelist-filtered to assignable records.
- Tests: `tests/Feature/AdminUserTest.php` — 7 tests covering permission
  gates, scoped visibility, cross-campus denial, self-edit denial,
  cross-institution denial, create/update/audit. **34/34 tests pass.**

- Academic engine schema (Phase 3, migration `2026_11_30_000003`, verified on
  MySQL + SQLite): academic_years/terms/calendar_events, education_levels,
  faculties, departments, shifts, curricula/curriculum_versions,
  subject_categories/groups, subjects, groups, subject_combinations(+items),
  subject_prerequisites, curriculum_subjects, programs, classes, sections,
  assessment_schemes/components, grading_scales/versions/rules,
  promotion/graduation policies. 27 ULID-keyed models generated.
- Reference seeders: 6 education levels, 5 curricula (nctb, cambridge,
  edexcel, ib, university), 7 subject categories, 3 subject groups.
- 15 new `academic.*`/`curricula.*` permissions seeded.
- Admin CRUD (Phase 3): academic years with inline term management
  (transactional sync), faculties and departments — all campus-scope
  enforced via CampusScopeService, audit-logged, permission-gated.
  Key Eloquent relations added (Campus→faculties/departments/programs,
  Faculty→departments, Department→programs, Program→classes,
  SchoolClass→sections, AcademicYear→terms, Section→class/year).
- Phase 3 integrity + CRUD tests: full chain, unique constraints, seeded
  data, year+terms creation, institution scoping, campus scope denial,
  cross-campus faculty rejection. **41/41 tests pass.**
- Admin CRUD (Phase 3, batch 2): programs (campus/dept/level/curriculum
  version), classes (program-scoped, per-program unique name), sections
  (class+year unique, shift/room scope-validated), subjects (global
  catalog, unique code). Campus→program/dept dropdown filtering via
  data attributes. **43/43 tests pass.**
- Admin CRUD (Phase 3, batch 3): shifts (campus-scoped, gated under
  classes.* permissions), curriculum browser + per-version subject
  mapping (composite-unique subject+level, compulsory/credits/marks,
  audit-logged add/remove). **44/44 tests pass.**
- Admin CRUD (Phase 3, batch 4 — completes engine): grading scales with
  versions + percent-range rules (transactional sync), assessment
  schemes with components per curriculum version, promotion/graduation
  policies per program (campus-scope enforced). **53/53 tests pass**
  (includes concurrent Phase 2 public-site work). **53/53 tests pass.**
- Phase 4 schema (migrations 000157–000159): geo_divisions/districts/
  upazilas, students + profiles/identifiers/addresses, guardians +
  student_guardians, documents, previous education, medical records,
  status histories; 12 admission tables (sessions→circulars→
  applications→documents/reviews/tests/interviews/merit/offers/
  waitlists); enrollments + status histories, promotions, subjects,
  course registrations, transfers. 33 ULID models generated.
- Phase 4 permissions: students.view/manage, student_medical.view,
  admissions.view/manage, enrollments.view/manage; granted to registrar.
- Admin CRUD: students (profile inline, status history on change,
  campus-scope via enrollments — empty scope treated as
  institution-wide), guardian linking (find-or-create by phone, one
  active link per student+guardian), enrollments (campus/program/class/
  section cascade validation, duplicate active + roll uniqueness,
  status history). **59/59 tests pass.**
- Admission workflow UI: sessions CRUD (year+campus scoped, unique name
  per year+campus), circulars per session (program must belong to session
  campus, open-circular status quick-toggle), applications index/show
  with filters, record-application modal (ULID reference, open circular
  only), review decisions, manual status transitions across 9 statuses.
  All campus-scope enforced + audit-logged. **65/65 tests pass.**
- Admission pipeline completed: per-session test schedules, per-
  application test results (upsert per schedule), interviews, offers
  with accept/decline response, waitlist positions, and convert-to-
  student (creates Student + profile + status history + guardian link,
  unique student_no per institution, application marked enrolled).
- Student sub-records on show page: addresses (geo division→district→
  upazila validated), identifiers (unique type+value), previous
  education, medical records — all campus-scope + audit-checked.
  **75/75 tests pass.**
- Merit lists: per-session/circular lists with one-click generate —
  ranks non-rejected applications by total test marks + interview
  scores, publishes ranked items view.
- Transfers: request (enrollment → campus, optional program) scoped to
  actor's campuses; approve updates the enrollment's campus/program and
  writes an enrollment status-history entry.
  **78/78 tests pass.**
- Enrollment subjects: edit page lists the program's curriculum-version
  subjects with assign/optional checkboxes; sync validates every subject
  belongs to the effective curriculum version.
- Bugfix: user_roles window comparisons now use whereDate — SQLite
  stores 'Y-m-d H:i:s' in date columns which broke string <= comparisons
  (MySQL unaffected but now consistent). Authz caches flushed in tests.
- Phase 5 schema (migrations 000160, 000175–000179): portal identity,
  teaching/attendance (designations, employees, teacher_assignments,
  class_routines/periods, lesson_plans, teaching_materials, homework,
  assignments/submissions, attendance_sessions + student_attendance +
  corrections/approvals, employee_attendance, leave types/applications/
  approvals, attendance devices + import logs) and exams/results
  (examination_sessions, exam_types, exams, exam_subjects,
  exam_assessment_components, exam_candidates, mark_entries,
  mark_submissions, mark_moderations, student_subject_results,
  student_exam_results, semester_results, result_publications,
  result_corrections, result_approval_histories, transcript_records).
  36 ULID models generated; bogus casts cleaned; relations added for
  the models used by admin UIs.
- Phase 5 permissions: employees.*, teaching.*, attendance.*,
  leave.*, exams.*, marks.*, results.* seeded; teacher role expanded.
- Admin CRUD (Phase 5, batch 1): designations (global, employees.*),
  employees (campus-scoped, optional user link, dept/designation
  cascade filters, show page lists teaching assignments), teacher
  assignments (employee/class/section/subject with campus cascade
  validation, delete + audit). **AdminPhase5Test.**
- Attendance sessions: create (campus→section cascade via class,
  optional subject/teacher), roster view of active enrollments, mark
  present/absent/late/excused per student (upsert, only enrollments in
  the session's section accepted), close locks editing. All
  campus-scope enforced + audit-logged.
- Exam pipeline (admin): examination sessions CRUD (campus+year+term
  cascade validation), exams under sessions (type/class/program/
  scheme/grading-scale), exam subjects with schedule+room (scheme
  components auto-attached per subject), candidate generation from
  active enrollments in the exam's class+year (idempotent).
  ExamTypeSeeder seeds MID/FINAL/CT/ASSIGN/PRACT.
  Manage routes registered before wildcard routes to avoid
  /create shadowing. **142/142 tests pass.**
- Mark entry: per-exam-subject sheet — candidates × assessment
  components grid, per-candidate status (entered/absent/exempt),
  marks validated 0..component max, transactional upsert of
  mark_entries, sheet submit (mark_submissions) and moderation
  records (mark_moderations, marks.moderate permission). Editing
  blocked for completed/cancelled exams.
- Results: calculate computes student_subject_results (total,
  percent→letter/grade_point via resolved grading scale — exam's
  scale version or scheme's curriculum-version scale) and
  student_exam_results (total, GPA mean of grade points, pass/fail);
  publish creates result_publications (results.approve). Results
  page shows per-subject marks + letters + GPA + status.
- Class routines: CRUD (campus+year+section cascade — section must
  match both campus and academic year) + period grid UI
  (weekday 1=Sat..7=Fri × period_no, subject/teacher/room/times,
  duplicate slot rejection, campus-validated employee/room).
- Leave management: leave_types CRUD (global or campus-scoped,
  new leave.manage permission granted to HR role), applications
  index/show (campus+own visibility), submit on behalf of employee,
  approve/reject decisions recorded in leave_approvals (single
  decision enforced). **164/164 tests pass.**
- Attendance corrections: request workflow against a student_attendance
  record (attendance.correct, reason required) → pending correction →
  approve/reject by attendance.approve (single decision, writes
  attendance_correction_approvals and applies new status on approval).
  Corrections index with status filter; session show page now viewable
  for closed sessions by attendance.view users (roster read-only) with
  per-row "Fix" modal for record holders. **169/169 tests pass.**
- Employee attendance: per-employee+date upsert (in_at/out_at/status:
  present/absent/leave/holiday/half_day), campus-scope enforced via
  employee.campus_id, index filterable by employee/date. SQLite date
  cast quirk handled via whereDate lookup.
- Result corrections: per-exam corrections page (results.view) —
  request form (results.correct) snapshots old_values and stores
  corrected gpa/total_marks/result_status/rank + reason; approve via
  results.approve applies new_values to student_exam_results and
  writes result_approval_histories; single decision enforced.
- Semester results: term picker (/admin/semester-results) → per-term
  calculate aggregates published exam GPAs per enrollment into
  semester_results (term GPA, cumulative CGPA across computed terms,
  credits_earned from curriculum_subjects credit_hours of passed
  subjects, standing thresholds). Transcripts: issue per enrollment
  with unique TR- document number (results.approve), campus-scoped.
  **174/174 tests pass.**
- Attendance devices: register/edit biometric/RFID/manual/API devices
  per campus (attendance.manage); CSV punch import upserts
  employee_attendance by employee_no+date (invalid rows skipped,
  partial status logged); every import writes attendance_import_logs
  (rows_count, status, importer) + audit entry. Recent-imports panel
  on the devices page. **186/186 tests pass.**
- Teaching content (admin, private-system model — staff accounts are
  admin-provisioned, no public signup): teacher assignment show page
  manages lesson_plans (title/description/draft|published) and
  teaching_materials (title/type) per assignment; homework CRUD
  section+subject scoped with campus enforcement via section→class;
  assignments CRUD (campus+section cascade — section must belong to
  campus, draft/published/closed, max_marks) with submission upsert +
  grading per enrollment (marks capped at max_marks, statuses
  submitted/graded/returned). File attachments deferred until the
  file-upload pipeline is wired to these tables. **192/192 tests
  pass.**
- Phase 6 finance core: migrations `000182_create_finance_tables`
  (fee categories/types/structures/items, student fee
  assignments/adjustments, invoices/items, payments/methods/gateways/
  events, allocations, refunds, scholarships, financial years/periods,
  chart of accounts, journal entries/lines, cash/bank accounts +
  transactions/reconciliations, expenses/income) and
  `000183_create_payroll_tables` (salary grades/structures/components,
  contracts, salary assignments, leave balances/documents/clearances,
  payroll periods/runs/items/components, salary payments); ~40 models;
  `JournalService` double-entry posting (balanced debit=credit,
  posted immutable); `Money` poisha helper; `FinanceSeeder` (payment
  methods, minimal COA per institution). Admin UI: `/admin/fee-types`
  (categories+types), `/admin/fee-structures` (items, BDT→poisha),
  `/admin/fee-assignments` (+discount/waiver/surcharge adjustments),
  `/admin/invoices` (generate from assignment, issue→journal, cancel),
  `/admin/payments` (record+verify, explicit or FIFO auto-allocation,
  unallocated remainder → student advance account 2200, payment
  journal Dr cash/bank Cr AR/advances). Finance reports: journal
  entry index/show (accounts.view, campus-line scoping), trial
  balance, per-account ledger with running balance, cashbook/bankbook
  (accounts 1000*/1100*). Payroll: periods CRUD-lite, per-campus run
  generation calculating gross/deductions/net from salary structures
  (fixed + percent_of_basic components), draft→approved→paid lifecycle,
  payment creates salary_payments + Dr 5000/Cr 1000|1100 journal
  (payroll.view/payroll.manage). Accounting ops: COA browser + account
  create (accounts.manage), expenses pending→approved/rejected
  (financial_approvals)→paid posting Dr 5100/Cr cash|bank, other income
  posting Dr cash|bank/Cr income account. Scholarships: CRUD
  (percent_bp or fixed amount, fee-type scoped, campus or
  institution-wide), applications with approve→student_scholarships
  award on the student's active enrollment, direct awards per
  enrollment, discount_rules CRUD. Invoice late fee: overdue issued/
  partial invoices accept a surcharge line item updating
  total/balance. HR admin: salary structure CRUD with earning/
  deduction components (fixed ৳ or % of basic, taxable flag,
  sort order) under payroll.manage; employee profile gains contracts,
  salary assignments (BDT→poisha, campus-matched structures),
  documents (type/title/expiry), exit clearances (pending→cleared/
  blocked), and leave-balance upserts — all employees.manage,
  campus-scoped, audit-logged. Refunds (payments.view/refund):
  request on verified payments (amount capped at payment minus
  prior approved/processed refunds), approve/reject, process posts
  reversal journal Dr AR 1200 / Cr cash 1000 or bank 1100 by
  payment method; fully refunded payments marked reversed. Cash/bank
  registers (accounts.view/manage): cash_accounts + bank_accounts
  per campus linked to postable asset COA accounts; bank register
  shows transactions with running book balance (debit=credit in/
  out); bank_reconciliations records statement vs book balance with
  difference. **223/223 tests pass.**
- Phase 9 library module (first slice): migration
  `000184_create_library_tables` (library_branches, book_categories,
  book_authors, book_publishers, books, book_author pivot, book_copies
  w/ unique accession per branch + unique barcode, library_memberships,
  book_issues, book_returns, book_reservations, library_fines);
  11 models; permissions `library.view/manage/circulate/fines.manage`;
  admin UI: `/admin/books` (bilingual catalog, author/category/publisher
  pickers, inline copy management), `/admin/library-members`,
  `/admin/book-issues` (checkout w/ availability+branch validation,
  return modal, auto overdue fine = days × branch fine_per_day_poisha,
  damaged condition → copy status), `/admin/book-reservations`
  (create/cancel), `/admin/library-fines` (manual BDT→poisha fines,
  paid/waived resolution), `/admin/library-masters` (branches w/
  campus+daily-fine, categories w/ parent, authors, publishers).
  All audit-logged; money via `Money` poisha helpers. Transport,
  hostel, inventory sub-modules still pending. **218/218 tests pass.**
- Phase 9 transport module: migration `000185_create_transport_tables`
  (vehicles w/ unique vehicle_no per institution + insurance/fitness
  expiry, drivers w/ optional user link + license expiry, transport_routes
  w/ unique code + monthly_fee_poisha, transport_stops w/ geo coords,
  transport_route_stops pivot w/ sequence+pickup/drop times, and
  student_transport_allocations linking student+route+stop+vehicle w/
  fee+status); 6 models; permissions `transport.view/manage/assign`;
  admin UI: `/admin/vehicles`, `/admin/drivers`,
  `/admin/transport-routes` (route form + inline stop management —
  create stop by name or pick existing, reorder via sequence, per-stop
  pickup/drop times), `/admin/transport-allocations` (student→route→stop
  assignment w/ vehicle + monthly fee in BDT→poisha, suspend/end).
  Delete guards: vehicle/route/stop-pivot with active allocations
  return 422. All audit-logged. Hostel and inventory sub-modules still
  pending. **230/230 tests pass.**
- Phase 6 close-out: refunds workflow (`/admin/refunds` — request on
  verified payments capped at payment minus prior approved/processed
  refunds, approve/reject under `payments.refund`, process posts
  reversal journal Dr AR 1200 / Cr cash 1000 or bank 1100 by payment
  method, fully refunded payments marked reversed) and cash/bank
  registers (`/admin/registers` — cash_accounts + bank_accounts per
  campus linked to postable asset COA accounts, bank register with
  manual transactions + running book balance, bank_reconciliations
  statement-vs-book). Expense categories admin on `/admin/expenses`
  (store/delete, delete blocked while in use). **223/223 tests pass.**
- Phase 9 hostel module: migration `000186_create_hostel_tables`
  (hostels w/ unique code + type boys/girls/mixed/staff + warden,
  hostel_buildings, hostel_rooms w/ capacity+fee, hostel_beds unique
  per room, hostel_allocations student→bed w/ fee+status,
  hostel_visitors w/ in/out, hostel_attendance unique per
  allocation+date, hostel_complaints w/ priority+resolution);
  8 models; permissions `hostel.view/manage/allocate/services`;
  admin UI: `/admin/hostels` (CRUD + show page managing buildings →
  rooms → beds tree with occupancy badges), `/admin/hostel-allocations`
  (allocate available beds — double-allocation and occupied-bed
  rejected, bed fee defaults from bed/room, vacate frees bed),
  `/admin/hostel-services/{visitors,attendance,complaints}` (visitor
  log+checkout, per-date attendance grid over active allocations,
  complaint lifecycle open→in_progress→resolved/closed).
  Inventory sub-module still pending. **237/237 tests pass.**
- Phase 9 inventory module: migration `000187_create_inventory_tables`
  (16 tables — asset_categories self-nesting, assets w/ unique asset_no
  + price/warranty/condition, asset_assignments staff-or-student,
  asset_maintenance log, suppliers, purchase_requests w/ JSON lines +
  approve/reject, purchase_orders w/ unique po_no + items, goods_receipts
  w/ JSON lines, inventory_items w/ unique item_no + min_stock +
  unit_cost_poisha, inventory_stocks per item/campus/location,
  stock_movements signed ledger, stock_issues + stock_returns,
  stock_adjustments); 15 models + `StockService` (stock row +
  movement written atomically); permissions `inventory.view/manage/
  purchase`; admin UI: `/admin/inventory-items` (catalog + stock levels
  + low-stock alerts + inline adjust/issue/return actions + open-issue
  returns), `/admin/assets` (CRUD + categories manager + per-asset
  assignment/return + maintenance log), `/admin/suppliers`,
  `/admin/purchase-requests` (multi-line PR + approve/reject),
  `/admin/purchase-orders` (draft→sent→partial/received lifecycle,
  dynamic line items, receive posts goods receipt + stock-in movements
  for linked inventory items), `/admin/goods-receipts`. All
  audit-logged; money via `Money` poisha helpers. **248/248 tests pass.**

- Phase 10 communication slice (parallel session + this session):
  notices lifecycle (draft→published→archived) with audience fanout
  into `notice_recipients` + read tracking; notification templates
  (channel/locale-keyed subject+body, status) and `notification_logs`
  delivery log (channel/recipient/status/error/sent_at — covers
  in-app/SMS/email/push channels in one table, so separate
  `sms_logs`/`email_logs`/`push_subscriptions` tables were not added);
  issued documents with templates, issue/verify/revoke and public
  token-verify route `/verify-document/{token}`; CMS document library.
  **Internal messaging** (`message_threads`/`messages`/
  `message_participants` schema existed unused — now wired):
  `MessagingController` + `/admin/inbox` (thread list w/ unread
  badges, new-thread composer, thread view, reply; participant-only
  authorization, cross-institution 404); permissions
  `messaging.view`/`messaging.send`; new "Communication" nav group
  (internal messages + notices + notifications links); EN+BN
  `portal.messaging.*` strings. Tests: `AdminCommunicationTest` +
  `AdminMessagingTest` (6 tests). Internal events slice:
  migration `000189` adds `events` (bilingual, campus/audience/
  capacity, draft→published→cancelled), `event_registrations`
  (registered/waitlisted/cancelled, capacity overflow → waitlist,
  unique event+user), plus `sms_logs`/`email_logs`/
  `push_subscriptions` channel tables per SRS; models Event,
  EventRegistration, SmsLog, EmailLog, PushSubscription;
  `InternalEventController` + `/admin/internal-events` (CRUD,
  publish/cancel, register user, update registration status,
  delete blocked when registrations exist); permissions
  `events.view`/`events.manage`; nav under Communication; EN+BN
  `portal.events.*` strings; `AdminEventsTest` (7 tests).
  **265/265 tests pass.** Remaining Phase 10 gap: SMS/email/push
  provider adapters writing delivery rows (blocked on provider
  credentials — tables and log model ready).

- Phase 12 security slice: `SecurityHeaders` middleware appended to
  the web group (X-Content-Type-Options, X-Frame-Options SAMEORIGIN,
  Referrer-Policy, Permissions-Policy, HSTS on HTTPS); SVG removed
  from `CmsMediaRequest` mimes (script-capable upload = stored XSS;
  NFR-SEC-02 "no executable uploads"); `SecurityHeadersTest` (2
  tests). Verified existing controls: login RateLimiter, OTP
  throttle, public-form throttles, upload MIME/size whitelist,
  permission middleware on all admin routes. **275/275 tests pass.**

- Phase 11 analytics: `AnalyticsController` + `/admin/analytics`
  (permission `reports.view`) — KPI cards (active students,
  employees, this-month verified collections in BDT, outstanding
  invoice balance) and three 6-month CSS bar charts (new
  enrollments, fee collections, attendance rate %; excused records
  excluded from denominator); campus filter + `CampusScopeService`
  scoping; institution scoping via campus joins (enrollments,
  payments, attendance sessions, employees have no direct
  institution_id); `AdminAnalyticsTest` (3 tests). Reports nav
  group: Analytics + Report Center. Scheduled-report runner:
  `reports:run-scheduled` artisan command (daily via scheduler)
  executes due `scheduled_reports`, reuses `ReportController::run`
  (visibility widened to public), writes CSV to local disk
  (`report-exports/`), records `export_batches` row, emails CSV
  attachment to recipients via `Mail::raw` + `email_logs` entries,
  advances `next_run_at`/`last_run_at`; failures recorded as
  failed batches without aborting the run.
  `ScheduledReportsCommandTest` (3 tests).

- Phase 12 system tables: migration `000191` creates the remaining
  SRS System-domain tables — activity_logs, security_events,
  data_access_logs, file_access_logs (insert-only, timestamps off),
  system_settings, system_integrations (encrypted credentials
  column), webhook_endpoints/webhook_events, import_batches,
  background_job_logs; 10 models with JSON casts. First consumer
  wired: report CSV export now writes `data_access_logs`
  (action=export, report key + row count + IP); `security_events`
  now written on permission middleware denials
  (`permission_denied`/warning w/ permissions+path+method) and OTP
  verify failures (`otp_failed`). `file_access_logs` wired into all
  document downloads: new `FileDownloadController` admin routes
  (`admin.student-documents.download`,
  `admin.employee-documents.download` — institution-scoped,
  permission-gated) plus self-service student/employee downloads in
  `MeController`; every download writes a `file_access_logs` row.
  Admin UIs updated: student show gained a Documents card, employee
  show doc list links to downloads. `AdminFileDownloadTest` (4) +
  `SecurityEventsTest` (3) incl. login_failed via LoginRecorder.
  Webhook pipeline: `Webhook::dispatch()` queues `webhook_events`
  for active institution endpoints subscribed to an event;
  `InternalEventController@publish` emits `event.published`;
  `webhooks:dispatch` command (everyMinute) POSTs pending events
  with `X-Webhook-Event` header, delivered/failed with 5-attempt
  retry; HMAC-SHA256 signing via `X-Webhook-Signature` when endpoint
  has a secret (migration 192 adds encrypted `secret` column;
  `secret_hash` retained). Webhook endpoint admin UI:
  `/admin/webhooks` CRUD + recent-deliveries table under
  `integrations.manage`, System nav group; secret auto-generated
  (32 chars) when blank and flashed once. **IDOR fixed in
  InternalEventController** — all event actions
  institution-scoped (404 cross-institution) + campus_id checked
  against user's institution. `AdminWebhooksTest` (4) +
  `WebhookDispatchTest` (3).
  Import pipeline now wired for reference data: `geo:import {file}`
  command imports division>district>upazila CSV hierarchy
  (upsert by name_en, optional `_bn` columns, per-row error capture
  capped at 50, idempotent) and writes `import_batches` rows
  (type `geo_reference`, global scope — migration 193 made
  `institution_id` nullable). `background_job_logs` wired via
  `JobRunLogger` on both scheduled commands + geo import.
  System settings/integrations UI and provider adapters remain.
  **308/308 tests pass.**
- Phase 11 reports slice: migration `000190` (`scheduled_reports`,
  `export_batches`); `ReportController` report catalog at
  `/admin/reports` — 10 real-query reports across academic
  (students-by-class, attendance summary), finance (fee collection,
  invoice aging, expense summary), HR (employee directory, leave
  summary), ops (library circulation, hostel occupancy, transport
  allocations) with campus/year/date filters enforced through
  `CampusScopeService`; CSV export streams and logs an
  `export_batches` row per download; scheduled reports CRUD-lite
  (daily/weekly/monthly, recipient list, next_run_at) under
  `reports.schedule`. Permissions `reports.view`/`reports.schedule`;
  nav "Report Center" in portal config. `AdminReportTest` (4 tests).
  **273/273 tests pass.** Remaining: scheduled-delivery runner
  (cron command + channel adapters), saved filter presets, PDF/print
  templates, analytics dashboards beyond the admin KPI dashboard.
- Public site overhaul + self-service notices: top nav rebuilt
  (CMS dropdowns now actually toggle — missing `data-bs-toggle`
  fixed, active states, Apply Online CTA, logo, clickable phone,
  portals in utility bar, enriched offcanvas); hero gains
  program-finder search + curricula chips + campus-cover image
  fallback; new homepage sections — open-admission strip, 6-stat
  bar (real student/employee counts), why-choose-us band,
  facilities strip (live library/transport/hostel counts),
  campuses grid, gallery strip, upcoming events, notice
  thumbnails (type-colored icon fallback). Announcement
  `cover_image_id`→`cms_media` (migration 000193) + admin picker.
  Privacy Policy + Terms seeded as CmsPages with footer links.
  `DemoDataSeeder` (~1000 lines, idempotent) seeds 3 campuses,
  12 programs/76 sections, 261 users (40 emp/120 stu/96 guardians,
  password `password`), attendance, notices+recipients, fee
  invoices/payments, exams/results, library/transport/hostel,
  open admission sessions, events — **fixed**: `$mkUser` closure
  missing `use ($roles)` silently skipped all `user_roles` rows.
  Self-service `/me` now shows a Notices card (latest 8 published
  recipients, unread badge, bilingual titles, mark-all-read via
  `POST /me/notices/read`). `SelfServiceTest` +1 (309 total).
  **309/309 tests pass.**

- Course registrations (Phase 4 close-out): `CourseRegistrationController`
  at `/admin/course-registrations` (`enrollments.view`/`enrollments.manage`)
  — per-term subject registration for active enrollments; term must belong
  to the enrollment's academic year; subjects validated against the
  enrollment's curriculum version (`curriculum_version_id` or program
  fallback); credits snapshotted from `curriculum_subjects.credit_hours`;
  idempotent upsert per enrollment+term+subject; registered↔dropped
  transitions; campus scope via `CampusScopeService`. Nav "Course
  registrations" under Students. `AdminCourseRegistrationTest` (3 tests).
- Student document pipeline: `students.documents.store` uploads to
  `local` disk as private `file_uploads` + `student_documents` row
  (PDF/JPG/PNG/WebP ≤10MB); verify/unverify stamps `verified_by`/
  `verified_at`; download via existing `FileDownloadController`
  (institution-scoped + `file_access_logs`). Upload form + verify
  buttons on student show Documents card. Tests in
  `AdminCourseRegistrationTest` (2 tests). **331/331 tests pass.**
- Dedicated parent portal: `parent` workspace in `config/portal.php`
  (role `parent` → `parent.dashboard`, own sidebar menu — Dashboard,
  My Children, Fees & Payments, Notices); `self` portal no longer
  claims the parent role. Routes in `routes/parent.php`:
  `/parent` dashboard (stat cards + child summaries + notices),
  `/parent/children` index, `/parent/children/{student}` full
  academics card (reuses `self.partials.student-card`), `/parent/fees`
  consolidated invoices+payments across children, `/parent/notices`
  paginated list, `POST /parent/notices/read`. `SelfServiceService`
  gained `guardianStudentIds`/`childSummaries`/`childCard`/`feesData`/
  `notices(Query)` — all scoped to verified `student_guardians` links.
  `layouts/app.blade.php` portal key now resolves generically
  (route-name prefix → portal, fallback to active grant's portal).
  `PaymentCheckoutController` now allows verified guardians to open
  checkout for child invoices (was student-owner or `payments.manage`
  only). EN+BN lang keys. `ParentPortalTest` (7 tests).
  **347/347 tests pass.**
- Per-role portal split: the shared `self` workspace is now divided
  into dedicated portals — `student` (`/student`), `teacher`
  (`/teacher`, incl. `faculty`), `staff` (`/staff`), `parent`
  (`/parent`); `self` (`/me`) remains for `alumni` and shared
  resource endpoints (result cards, document downloads, leave apply).
  Each portal has its own route file (`routes/{student,teacher,
  staff,parent}.php`), controller namespace
  (`{Student,Teacher,Staff,Parent}Portal`), dashboard and notices
  pages; teacher/staff share `portal/employee-dashboard` +
  `portal/notices.index` views. `self/dashboard` sections extracted
  to `self/partials/{notices-card,employee-card,library-card,
  leave-card}` reused by all portals. `role_dashboards` maps
  student/teacher/faculty/staff/parent/alumni to their portals;
  `MeController::applyLeave` now redirects back to the submitting
  portal. `RolePortalTest` (5 tests).

- System-wide audit hardening (post-Phase-12 review):
  - **Tenant scope**: `UlidModel` + `User` now apply a global
    `institution` scope — authenticated queries on any table with
    `institution_id` are constrained to the actor's institution
    (NULL = shared/global rows remain visible); unauthenticated
    contexts (login, payment callbacks, jobs, seeders) unaffected.
    `Institution::currentId()` replaces `Institution::value('id')`
    so writes attach to the actor's institution, not row #1.
  - **Document downloads**: `FileDownloadController` now enforces
    campus scope (student via enrollments, employee via campus) in
    addition to permission + institution checks.
  - **Result immutability**: `results.calculate` is rejected once a
    `ResultPublication` exists — post-publish amendments require the
    result-correction workflow.
  - **Result calc performance**: mark entries eager-loaded once
    (was N+1 per candidate×subject); exam GPA is now credit-weighted
    via `curriculum_subjects.credit_hours` when the exam's scheme
    resolves a curriculum version (simple mean fallback).
  - **Numbering races**: journal entry, receipt, invoice, document,
    expense/income, PO and PR numbers now generated under
    `lockForUpdate` inside transactions; per-campus sequences for
    expense/income numbers (unique is per campus); `issued_documents`
    sequence made global to match its global unique constraint.
  - **Payments**: only one open transaction per payable invoice —
    a second initiate while one is in flight is rejected; guardian
    (verified `student_guardians` link) authorization added to the
    JSON payment API to match the checkout controller.
  - **Audit**: `Audit::record` auto-fills `campus_id` from the
    subject's `campus_id` attribute when not passed.
  - **Security headers**: Content-Security-Policy added
    (self-hosted assets; inline scripts/styles allowed for Blade).
  - **Mass assignment**: `UlidModel::fill()` strips the primary key
    so `$guarded = []` models cannot have their PK overwritten via
    mass assignment.
  - Regression tests: recalc-after-publish 422, cross-campus document
    download 403, duplicate open payment transaction rejected.

- SMS Center upgrade + admin portal UX (migration `000197`):
  `sms_templates` table + CRUD-lite UI (`/admin/sms/templates`,
  `integrations.manage`); campaign `scheduled_at`/`sender_id`/
  `template_id`/`started_at`/`completed_at` columns; `sms_logs.sender_id`.
  `SmsCampaignService` owns the lifecycle — recipients resolved via
  `lazyById` chunks, phones normalised (`App\Support\BdPhone`) and
  deduplicated, zero-recipient campaigns rejected, scheduled sends via
  `ProcessScheduledSmsCampaign` delayed job, `retryFailed` re-queues
  failed logs (decrements failed_count), `cancel` marks queued logs
  `cancelled` (SendSmsJob skips non-queued logs), terminal status
  computed as sent/partial/failed with `completed_at`. Campaign form:
  template picker (fills body+purpose), live SMS segment counter
  (GSM-7 vs UCS-2, `App\Support\SmsSegments`), live recipient-count
  preview (`POST /admin/sms/campaigns/preview`), optional sender ID
  (BulkSMSBD `senderid` override via `SmsMessage::senderId`), optional
  schedule. New campaign detail page (`/admin/sms/campaigns/{id}`)
  with stat cards, delivery log (status/recipient filters), retry +
  cancel actions. SMS index gained today/queued/campaign stat cards.
- Admin portal UX: dashboard "Operations" widget (pending refunds,
  result corrections, expenses awaiting approval, today's SMS
  sent/failed/queued — permission-gated rows, leave-attention route
  fixed); topbar notification bell (`App\Support\NoticeBell`) showing
  unread published notice recipients with mark-all-read; admin global
  search (`/admin/search`, students/users/invoices/campuses,
  per-section permission gates) + topbar search box; audit-log
  browser (`/admin/audit-logs`, `audit.view` filters: action prefix,
  actor, campus, date range, campus-scoped) + CSV export
  (`audit.export`). Nav items: Audit Logs + Search under System.
  `SmsCampaignCenterTest` (12 tests).

- Admin gap-fill modules (schema existed, no admin UI — now covered):
  - Academic calendar (`/admin/calendar`, `academic_years.view/manage`):
    CRUD for `academic_calendar_events` with year/type/campus filters,
    campus-scoped visibility, audit-logged.
  - Subject taxonomy (`/admin/subject-taxonomy`, `subjects.view/manage`):
    `subject_categories` + `subject_groups` CRUD; delete blocked (422)
    when a category is referenced by subjects.
  - Subject combinations (`/admin/subject-combinations`,
    `subjects.view/manage`): `groups` (program elective groups) +
    `subject_combinations` + items — create group per program,
    combination with multi-subject picker, rename/resync items;
    campus scope enforced via the parent program.
  - Promotions (`/admin/promotions`, `enrollments.view/manage`):
    year-end promotion run — source/destination academic-year +
    section selects with live active-enrollment preview, optional
    `promotion_policies` link; creates the new-year enrollment,
    closes the old one (`completed` + `ended_on`), writes
    `enrollment_status_histories` + `enrollment_promotions` audit
    rows; students already enrolled in the target year are skipped;
    section↔year consistency validated; campus scope enforced.
  - System jobs (`/admin/system-jobs`, `audit.view`): read-only
    observability for `background_job_logs` + `import_batches`.
  - Integrations registry (`/admin/integrations`,
    `integrations.manage`): `system_integrations` list with
    activate/deactivate toggle + JSON `settings` editor (credentials
    stay encrypted, never rendered); invalid JSON rejected.
  - Nav: new items under Students (Promotions), Academic (Calendar,
    Subjects ▸ Taxonomy/Combinations), System (System Jobs,
    Integrations); `NavBadges` now wired into `PortalNavigation` +
    sidebar rendering (pending leave/refunds/corrections/messages
    counts as red pills, permission-gated, computed once per menu).
  - EN+BN lang keys for all new pages. `AdminGapModulesTest`
    (7 tests).

- Admin portal chrome completion (1 Dec 2026):
  - Dark/light theme: `<html data-bs-theme>` persisted in
    `localStorage('erp-theme')`, applied pre-paint; topbar toggle;
    dark overrides for all custom ERP chrome in `public/css/app.css`.
  - Language switcher in the portal topbar (`locale.switch`, en↔bn).
  - Academic-year context: `POST /portal/year` stores
    `portal.academic_year_id` in session (institution-validated,
    audit-logged `auth.year_switch`); admin topbar selector;
    `AdminDashboardService` filters active-student and pending-
    admission KPIs by the selected year.
  - Sidebar: menu filter box (`#erpNavSearch`) + collapsed-group
    persistence (`localStorage('erp-nav-collapsed')`).
  - System info page `/admin/system` (`institution.manage`):
    institution/software/health/record-count/modules/recent-activity.
  - Dashboard finance widget (payments.view/invoices.view/accounts.view):
    month collections, outstanding balance, open-invoice count and a
    6-month collection trend — real `payments`/`invoices` data,
    campus- and academic-year-scoped.
  - Topbar quick-actions dropdown (`App\Support\QuickActions`, shared
    with the dashboard widget list).
  - Term/semester selector: `POST /portal/term` stores
    `portal.academic_term_id` (validated against the selected year,
    audit-logged `auth.term_switch`); topbar selector appears once a
    year is chosen; year switch auto-clears the term. New "Academics"
    dashboard widget (permission-gated): examination sessions, course
    registrations, semester results and today's attendance sessions —
    filtered by the active year/term context.
  - Security page session registry: active `user_sessions` listed on
    `/security` with per-session revoke and "sign out all other
    devices" (`auth.session_revoked`, `auth.sessions_revoked_others`
    audit events; revoking the current session forces re-login).
  - PDF exports via barryvdh/laravel-dompdf (dompdf 3.1): invoice PDF
    (`GET /admin/invoices/{invoice}/pdf`) and official transcript PDF
    (`GET /admin/transcripts/{record}/pdf`) — campus-scoped,
    permission-gated, print-ready A4.
  - Tests: year-switch filtering + foreign-year 403 + term-switch
    rules + system-info gate + finance/academic widget gating
    (AdminDashboardTest); session revocation + PDF downloads
    (SecurityAndDocumentsTest).
- Portal coursework submissions (migration `000198`):
  `homework_submissions` (homework_id + enrollment_id unique,
  submitted_at/marks/status mirroring `assignment_submissions`).
  Students self-submit homework via `POST /student/homework/{id}/submit`
  (graded work locked, returned work resubmittable, audit-logged);
  teachers grade the section roster at `GET/POST
  /teacher/homework/{id}` — access enforced by the same
  (section, subject) teacher-assignment coverage rule as attendance.
  Admins get the same roster + per-student record/grade modals at
  `/admin/homework/{id}` (campus-scoped, `teaching.view`/`teaching.manage`).
  Student/parent academics card now shows homework submission status
  + submit button (student portal only). EN+BN keys.
  `HomeworkSubmissionTest` (6 tests); suite 417/417.

## Known limitations / next tasks

- Email/SMS OTP sign-in toggle and TOTP authenticator-app enrollment
  are implemented on `/security` (`users.two_factor_secret` +
  hashed single-use recovery codes; login chains password → TOTP →
  OTP when both are enabled).
- `user_roles` history is replaced on edit (assignments are current-state,
  not historical records — documented decision).
- `phpunit.xml` uses SQLite `:memory:`; MySQL-specific constraints should get a
  dedicated CI check before release.
- PDF documents embed Noto Sans Bengali (regular + bold, bundled in
  `resources/fonts`, registered with dompdf via `App\Support\PdfFonts`)
  and render names in the active locale (Bangla fields when `bn`).
- No dedicated portal logins (`/admin/login`, `/teacher/login`, …) —
  single `/login` for all identities; portals are role-routed workspaces
  (intentional design, not a gap).

## Verification commands (all green at this commit)

```
composer validate                 # valid
php artisan migrate:status        # 103 migrations, 0 pending (MySQL)
php artisan route:list            # 693 routes
php artisan test                  # 395 tests
```

UAT checklist: `DOCUMENTATION/20-PRODUCTION-DEPLOYMENT.md` §7.
