# 10 — Portal Test Plan

Status: **Proposed**. Builds on existing suite (59 tests, SQLite `:memory:`). New tests land with each phase; this is the coverage matrix.

## 1. Test infrastructure

- PHPUnit feature tests per portal: `tests/Feature/Portals/{Portal}Test.php`.
- Factories needed: `UserFactory` (exists? verify), `StudentFactory`, `GuardianFactory`, `EnrollmentFactory`, `RoleFactory`/helpers to grant roles+scope, `CampusFactory`, `DepartmentFactory`. Add missing factories in Phase 1.
- Helpers: `actingAsRole(user, roleKey, campusId?)` to create scoped grants; `assertForbidden/NotFound` conventions.

## 2. Coverage matrix

### Identity & roles
- single-role login → correct portal redirect
- multi-role user → portal picker shown; switch works; switch audited
- expired `ends_on` grant → denied
- revoked role (ends_on set) → denied
- suspended user (`status≠active`) → login rejected (exists)
- `must_change_password` gate on portal routes
- default portal resolution order

### Permissions
- each portal route: authorized role → 200; unauthorized → 403
- hidden menu item still 403 on direct URL (security ≠ UI)
- OR-permission routes behave as documented
- API (when added): token ability checks

### Data scope
- campus A user cannot read/write campus B records (students, enrollments, users, admissions, fees)
- department A vs B isolation (post-FK fix)
- teacher → unassigned class/section/subject denied
- class teacher vs subject teacher distinctions
- parent → own children only; `can_pay=false` blocks payments; unverified guardian link denied
- student → own records only (fees, results, timetable, library, transport)
- driver → only assigned vehicle/route; no unrelated student PII
- warden → assigned hostel only
- accountant/cashier → salary data denied; cashier refund denied
- auditor → write attempts denied

### Workflows
- each workflow: submit → approve → reject → request-changes → cancel paths
- duplicate approval prevention; self-approval denial; reassignment
- invalid transition rejected; audit trail complete
- financial: journal post≠reverse perms; posted journal immutable
- academic: marks enter/verify/moderate/publish separation; publish requires approval

### Portal UI
- dashboard renders real data (assertSee counts), no fake widgets
- nav renders only permitted items; active state correct
- mobile: layout smoke (assert key elements present; visual check manual)
- forms: validation errors (en + bn messages), file upload rules
- tables: search/filter/pagination/sort
- notifications: create → unread count → mark read
- role switcher visible only for multi-role; campus switcher only multi-campus
- Bangla locale renders bn labels

### Regression
- existing 59 tests keep passing
- admin CRUD unaffected by nav/scope refactors
- public site unaffected

## 3. Execution gates

- `php artisan test` green before marking any portal done.
- New portal not "complete" until: routes+policies+scope+views+tests+docs updated (per AGENTS.md workflow: migration → model → request → service → policy → controller → routes → blade → tests → docs).
- Manual checklist per portal: desktop/tablet/mobile, bn/en, empty states, error states.
