# 03 — Role–Permission Matrix

Status: **Proposed baseline** for Phase 1. Current catalog has 45 permissions (`PermissionSeeder`); rows below add the portal/module permissions each role bundle needs. `all` = full catalog. Entries are the *minimum* bundle; institutions may clone roles and extend.

## 1. Permission naming

`module.resource.action` — enforced by `CheckPermission` (`permission:a.b.c|d.e.f` OR semantics). New modules append permissions via seeder updates (idempotent `updateOrCreate`).

## 2. Existing catalog (45 keys — implemented)

institution.*, campus.*, building.*, users.*, roles.*, audit.*, files.*, academic_years.*, faculties.*, departments.*, programs.*, classes.*, subjects.*, curricula.*, academic.report, announcements.*, messages.*, students.*, student_medical.view, admissions.*, enrollments.*.

## 3. New permission keys required by portals (to be added in Phase 1+ per module phase)

- `attendance.view/.manage/.correct`, `marks.view/.enter/.verify/.moderate`, `results.view/.approve/.publish`
- `fees.view/.collect/.manage/.approve/.refund`, `payments.view/.record/.verify`, `accounts.view/.manage`, `journal.view/.post/.reverse`, `payroll.view/.process/.approve`
- `hr.view/.manage`, `leave.view/.apply/.approve`, `recruitment.*`
- `library.view/.manage/.issue/.return`, `transport.*`, `hostel.*`, `inventory.*`, `procurement.*`
- `notifications.*`, `search.*`, `support.*`, `calendar.*`, `reports.*` per module
- `portal.switch` (implicit — any authenticated user with >1 role)

## 4. Role → permission bundle (baseline)

| Role | Bundle summary |
|---|---|
| `super_admin` | all + system settings, integrations, backups |
| `institution_admin` | all except platform-only (integrations/backup keys gated separately) |
| `campus_admin` | campus-scoped subset: campus.view/update, users.view/create/update, students.*, admissions.*, enrollments.*, classes.*, attendance.view, announcements.manage, reports scoped to assigned campuses |
| `principal` | academic oversight: academic_years.view, classes.view, students.view, attendance.view, marks.verify (not enter), results.approve, announcements.manage, reports, discipline module later |
| `vice_principal` | principal subset minus results.approve (configurable) |
| `vice_chancellor` | executive read + approvals across faculties/departments (university only) |
| `registrar` | students.*, enrollments.*, records/certificates/transcripts module, admissions.view, audit.view |
| `academic_admin` | academic_years.*, faculties.*, departments.*, programs.*, classes.*, subjects.*, curricula.*, enrollments.*, timetable module |
| `hod` | departments.view (assigned), programs/courses view, enrollments.view, academic.report, approvals for dept |
| `admission_officer` | admissions.view/manage (inquiries, applications, documents, interviews within scope) — NOT fees |
| `admission_manager` | admissions.* + team assignment + reports |
| `exam_controller` | exams.*, marks.verify/.moderate, results.approve/.publish (publish gated) |
| `exam_officer` | exams.view/manage ops: routine, room allocation, admit cards |
| `result_processor` | marks.enter/.verify, results.view, calculation — no publish |
| `teacher` | own-classes scope: attendance.manage (assigned), marks.enter (assigned), homework/materials (new modules), students.view scoped, leave.apply |
| `accounts_admin` (accounts manager) | fees.*, payments.verify, accounts.*, journal.post (not reverse), financial reports |
| `accountant` | fees.view, payments.record/.verify, accounts.view, journal.view/post draft |
| `cashier` | fees.view, payments.record only — no refunds/structure edits |
| `finance_controller` | finance.*: budgets, statements, reconciliation, approvals, journal.reverse |
| `hr_manager` | hr.*, leave.approve, recruitment.*, payroll.view (not process) |
| `hr_officer` | hr.view, employee records, documents, attendance corrections, leave.view |
| `payroll_officer` | payroll.view/.process — no approve |
| `student` | self-scope only: own record, timetable, attendance, results, fees view, payments own, admit cards, library own, transport own, support.create |
| `parent` | relationship-scope: linked children only — attendance/results/fees view per `can_pay`, payments if can_pay, communication, support |
| `alumni` | alumni profile, events, career — no active records |
| `librarian` | library.view/.manage/.issue/.return/.fines |
| `library_assistant` | library.view, issue/return ops only |
| `transport_manager` | transport.* manage: vehicles, routes, drivers, fees |
| `transport_officer` | transport.view, assignments, requests |
| `driver` | own vehicle/route/trip status, issue report — minimal student PII |
| `hostel_manager` | hostel.* manage: buildings, rooms, allocations, fees view |
| `warden` | hostel.view scoped to assigned building: residents, visitors, incidents |
| `receptionist` | visitors, appointments, inquiry registration, directory — no academic/finance/HR data |
| `inventory_manager` | inventory.* manage: items, stock, assets, requisitions approve, POs |
| `storekeeper` | inventory.view, stock receive/issue/transfer — no adjustments/PO approval |
| `procurement_officer` | procurement.*: requisitions, suppliers, quotations, POs, deliveries |
| `support_agent` | support.* tickets within assigned queue/categories |
| `staff` | self-service: own profile, attendance, leave.apply, payslip view (if authorized), documents, tasks, notices, support.create |
| `auditor` | read-only: audit.view/export, authorized financial/academic reports — no writes |
| `external_examiner` | exam scripts/marks entry for assigned papers only (optional) |

## 5. Data scope summary (applied per request)

| Scope dimension | Mechanism | Status |
|---|---|---|
| Institution | `users.institution_id`, `campuses.institution_id` | ✅ implemented |
| Campus | `CampusScopeService` + `user_roles.campus_id` + `user_campus_assignments` | ✅ implemented (extend usage) |
| Department | `user_roles.department_id` (no FK yet) + NEW `user_department_assignments` | 🟡 schema partial |
| Class/section | teaching assignments table (NEW — `class_teacher_assignments`, `teacher_subject_assignments`) | ⬜ needed for teacher scope |
| Student self | `students.user_id = auth.id` | 🟡 column exists, linking missing |
| Guardian→child | `student_guardians` (`verified_at`, `can_pay`, `ends_on`) | ✅ pivot exists |
| Employee self | `employee_profiles.user_id` | ⬜ table missing |
| Record assignment | per-module assignment tables (invigilator, driver-vehicle, warden-hostel) | ⬜ per module |

## 6. Maker–checker rules (baseline)

- Journal post vs reverse: different permissions.
- Payroll process vs approve: `payroll.process` ≠ `payroll.approve`; approver ≠ preparer enforced in service.
- Marks enter/verify/moderate/publish: four distinct permissions; publisher requires `results.publish`.
- Refunds: `fees.refund` + approval workflow; cashier excluded by default.
- Result publication: never by the entering teacher; controller approval required.
- Self-approval: blocked by default; institutional policy flag may allow with audit note.
