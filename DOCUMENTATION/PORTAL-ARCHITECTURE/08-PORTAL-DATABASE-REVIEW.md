# 08 — Portal Database Review

Status: **Audit of existing schema + proposed additions**. Existing migrations 000100–000159 are the base; portal-layer additions listed below are proposals pending Phase 1 ERD sign-off.

## 1. Existing schema — verdict per area

| Area | Tables | Verdict |
|---|---|---|
| Identity | users, user_profiles, user_campus_assignments, user_sessions, login_histories, user_verifications | ✅ good; sessions/verifications unpopulated; add employee_profiles + user_department_assignments |
| RBAC | roles, permissions, role_permissions, user_roles | ✅ strong (scoped, dated grants); fix dept FK + revocation semantics |
| Audit/files | audit_logs, file_uploads | ✅ append-only audit; reuse for portal events |
| Org | institutions, campuses, buildings, rooms, campus_settings | ✅ |
| Academic | years, terms, calendar, levels, faculties, departments, shifts, curricula(+versions/subjects/prereqs/combinations), subjects(+categories/groups), programs(+groups), classes, sections, groups, assessment_schemes/components, grading_scales(+versions/rules), promotion/graduation policies | ✅ comprehensive |
| People | geo_*, students, student_profiles/identifiers/addresses/documents/previous_education/medical/status_histories, guardians, student_guardians, student_transfers (in pending 157/159) | ✅ schema done; needs migrate + linking flow |
| Admissions | sessions, circulars, applications, documents, reviews, tests(+results), interviews, merit_lists(+items), offers, waitlists (pending 158) | ✅ rich; needs portal UI + workflow binding |
| Enrollments | student_enrollments, status_histories, promotions, enrollment_subjects, course_registrations (pending 159) | ✅ |
| Finance/HR/Attendance/Exam/Library/Transport/Hostel/Inventory/Notifications/Tasks | — | ⬜ **entirely missing** — biggest schema gap |

## 2. Proposed new tables (Phase 1 portal layer)

| Table | Purpose | Notes |
|---|---|---|
| `employee_profiles` | HR identity (user_id, employee_no, department_id, designation, campus_id, join_date, type, status) | ULID; complements user_profiles |
| `designations` | HR designation catalog | optional phase 6 |
| `user_department_assignments` | dept scope mirror of campus assignments | ULID, dates, status |
| `teacher_class_assignments` / `teacher_subject_assignments` | teacher→class/subject scope | required for teacher portal isolation |
| `class_teacher_assignments` | class→teacher (primary) | principal/VP oversight |
| `notifications` + `notification_preferences` | in-app notification center | DB channel now; email/SMS later |
| `user_tasks` | task center (assigned tasks, deadlines) | generic, module-agnostic |
| `workflow_definitions/steps/instances/actions` | approval engine (doc 07) | see 07 |
| `navigation_menus`/`navigation_items` | DB-driven nav (optional; config-first recommended) | defer decision |
| `dashboard_widgets`/`widget_assignments` | widget registry (optional; config-first) | defer |
| `portal_preferences` | per-user default portal/role/campus | could fold into user_profiles/session |
| `support_tickets`(+replies) | helpdesk module | phase 8/9 |
| `academic_events` reuse `academic_calendar_events` | calendar | exists ✅ |

Per-module tables (finance, HR, attendance, exams, library, transport, hostel, inventory) are specified in each module phase's own ERD before migration — do not bulk-create now.

## 3. Schema rules reaffirmed

- ULID `id` CHAR(26) for all new domain tables; FKs `<entity>_id`; indexes on scope columns (`campus_id`, `department_id`, `user_id`, `status`).
- Money = BIGINT poisha only (`fee_poisha` precedent on admission_circulars).
- No cascade deletes on academic/financial history; `cascadeOnDelete` only on pure identity pivots (existing pattern acceptable there).
- Status columns → PHP enums + transition maps.
- Bilingual: `name_en`/`name_bn` on user-facing entities.
- `user_roles.department_id` FK fix + `users.phone/email` identifier requirement + `users.status` enum.

## 4. Migration order note

Pending 154–159 must run before portal work touching students/admissions/enrollments. New portal migrations continue numbering from 000160+.
