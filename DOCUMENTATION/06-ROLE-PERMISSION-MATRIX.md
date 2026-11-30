# 06 — Role & Permission Matrix

**Status:** Phase 1 baseline. System roles are seeded globally; institutions may
add custom roles. Permission keys follow `module.resource.action`.

## Permission catalog (Phase 1 seed)

Core/admin permissions seeded now; module permissions are appended per phase.

| Permission | Description |
| --- | --- |
| institution.view / .update / .manage | Institution profile & settings |
| campus.view / .create / .update / .manage | Campus CRUD & assignments |
| building.view / .manage | Buildings, floors, rooms |
| users.view / .create / .update / .suspend / .manage | Identity administration |
| roles.view / .manage | Role & permission management |
| audit.view / .export | Audit log access |
| files.view / .upload / .delete | File registry & private docs |

Module permissions (`students.*`, `admissions.*`, `attendance.*`, `marks.*`,
`results.*`, `payments.*`, `journal.*`, `payroll.*`, `library.*`, `transport.*`,
`hostel.*`, `inventory.*`, `cms.*`, `reports.*`) are seeded when each module
lands — the catalog is data-driven so additions need no code change.

## System roles (Phase 1)

| Role key | Scope | Key permissions |
| --- | --- | --- |
| super_admin | institution-wide | all permissions |
| institution_admin | institution-wide | all except role deletion safeguards |
| campus_admin | assigned campuses | campus.*, users.view, audit.view (campus-scoped) |
| registrar | assigned campuses | users.*, students.* (phase 4), audit.view |
| accounts_admin | assigned campuses | payments.*, journal.* (phase 7) |
| hr_admin | institution | employees.*, payroll.* (phase 8) |
| teacher | assigned classes (phase 5) | attendance.mark, marks.enter (scoped) |
| student | self | portal self-service only |
| parent | linked children | children-scoped views only |
| librarian / transport_mgr / hostel_mgr / inventory_mgr | module scope | module permissions (phase 9) |
| receptionist | campus | enquiries, admissions.view (phase 4) |

## Scope rules

- `user_campus_assignments.access_level`: `member` < `manager` < `admin`.
  Level gates destructive campus operations in Policies.
- Roles may additionally carry `campus_id`/`department_id` on `user_roles`
  for finer scoping; effective scope = intersection of assignments.
- System roles (`is_system=true`) cannot be deleted or have permissions
  stripped below their seeded baseline — enforced in RolePolicy.
- A user may hold multiple roles; permissions union, scope intersects.

## Phase 1 acceptance

- Seeder creates all permissions + system roles idempotently.
- `super_admin` bypass documented and tested.
- Every portal route group will map to required permissions in
  `07-ROUTE-ARCHITECTURE.md` as portals are built.
