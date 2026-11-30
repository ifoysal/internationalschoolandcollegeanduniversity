# 01 — Role & User Architecture

Status: **Proposed** (design for Phase 1; current schema partially implements it).

## 1. Identity model (target)

One central identity per person. Roles and profiles are attributes, not identities.

```
users ─┬─ user_profiles            (1:1, display names EN/BN, photo, locale, gender, dob)
       ├─ student_profiles         (1:1 via students.user_id, nullable until linked)
       ├─ employee_profiles        (NEW — see §5)
       ├─ guardians                (1:1 via guardians.user_id, nullable until linked)
       ├─ user_roles               (N:M roles with scope + validity window)
       ├─ user_campus_assignments  (N:M campuses, access_level)
       ├─ user_department_assignments (NEW — see §5)
       ├─ user_sessions            (active session registry — to be populated)
       └─ user_verifications       (OTP/verification codes)
```

Rules:
- A role is a responsibility, not a person. `teacher` + `parent` on one `users` row is the intended multi-role case.
- `student_profiles` ≠ enrollment; `employee_profiles` ≠ HR role; `guardian` link ≠ blanket child access (use `student_guardians` pivot with `verified_at`, `can_pay`, `ends_on`).
- `students.user_id`, `guardians.user_id` are nullable FKs; accounts are provisioned through explicit linking workflows, never silently.

## 2. Role catalog (finalized for this build)

Existing system roles (RoleSeeder): `super_admin`, `institution_admin`, `campus_admin`, `registrar`, `accounts_admin`, `teacher`, `student`, `parent`.

Required additions mapped to the master prompt (system roles, `institution_id = null`):

| Group | Role keys to add |
|---|---|
| Executive | `principal`, `vice_principal`, `vice_chancellor`, `director`, `hod`, `academic_admin`, `board_member` (optional) |
| Admissions | `admission_officer`, `admission_manager` |
| Examination | `exam_controller`, `exam_officer`, `result_processor` |
| Finance | `accountant`, `cashier`, `finance_controller` (accounts_admin exists → keep as accounts manager) |
| HR | `hr_manager`, `hr_officer`, `payroll_officer` |
| Services | `librarian`, `library_assistant`, `transport_manager`, `transport_officer`, `driver`, `hostel_manager`, `warden`, `receptionist`, `inventory_manager`, `storekeeper`, `procurement_officer`, `support_agent` |
| Other | `staff`, `alumni`, `auditor`, `external_examiner` (optional), `class_teacher` (overlay on `teacher` via assignment, not separate role unless needed) |

Implementation note: implement as **one seeded role per job function** only where permissions/workflows differ; job titles that share identical access (e.g. `faculty` vs `teacher` at university level) may share a role or use curriculum-conditional navigation. Roles are institution-cloneable (`institution_id` set) per existing design.

## 3. Multi-role & assignments

- `user_roles` grants: `(user_id, role_id, campus_id?, department_id?, starts_on, ends_on)`. `UserRole::isActive()` already evaluates the window — keep.
- `user_campus_assignments`: campus access independent of role grants.
- NEW `user_department_assignments(user_id, department_id, access_level, starts_on, ends_on)` — mirror campus assignments. Also add FK `user_roles.department_id → departments.id` via new migration (ordering bug: column predates departments table).
- Revocation = set `ends_on`, never delete. Fix `UserController::syncRoles()` to upsert/expire instead of `delete()`.
- Effective-dated, auditable: every grant/revoke writes `audit_logs` (`users.roles.sync`, `users.roles.revoke`).

## 4. Role context switching

- Session key `portal.active_role_id` + `portal.active_campus_id` + `portal.active_department_id`, set only to values validated against active grants.
- `RoleSwitcher` component lists only roles the user currently holds (active window, non-expired); switching re-validates grant, writes audit `auth.role_switch`, regenerates nothing secret but refreshes authorized nav/context.
- Switching **narrows or changes presentation**; it never unions permissions across roles beyond what grants already allow (permissions already union across active roles — the switcher controls *which workspace/default scope is presented*, not a privilege boundary). Document this explicitly: the security boundary is permission+scope, the switcher is UX + default context.
- Default landing: after login choose the "primary" role (configurable per user in profile prefs; else highest-privilege portal the user can access, else `staff`/`student`/`parent` self portals).

## 5. New/changed schema (Phase 1 candidates)

| Change | Why |
|---|---|
| `employee_profiles` (user_id, employee_no, designation_id?, department_id, campus_id, join_date, employment_type, status) | HR/staff identity per SRS |
| `user_department_assignments` | department data scope |
| FK `user_roles.department_id → departments.id` | integrity |
| `portal_preferences` / extend `user_profiles` with `default_role_id`, `locale` (already has `preferred_locale`) | landing + UX |
| `active_context` stored in session (no table needed initially); optional `user_active_contexts` only if multi-device context persistence required | context |
| Populate `user_sessions` on login; revoke on logout/password change | session management UI |
| `designations` table (or reuse `departments` + free text initially) | HR module |

Deferred: OTP tables exist; implement `UserVerification` service when SMS/email provider chosen.

## 6. Authorization resolution order (every request)

1. `auth` — who (users.status=active, session valid).
2. `password.changed` — forced-change gate.
3. Active role context — session `portal.active_role_id` must map to an active `user_roles` grant.
4. `permission:{key}` middleware — `User::hasPermission()` (fix N+1 via cached permission set per request).
5. Data scope — `CampusScopeService` (+ new `DepartmentScopeService`) applied in controller/service/query layer; Policies for object-level checks.
6. Relationship scope — guardian→student via `student_guardians`, teacher→class via teaching assignments, student→self.
7. Workflow state — status transition maps (per module, later phases).

## 7. Known gaps carried into Phase 1 (from audit)

- `syncRoles` hard-delete → ends_on-based revocation + role-grant audit.
- Restrict assignable roles: non-unrestricted admins cannot grant `super_admin`/`institution_admin`.
- `UserRequest` must require ≥1 of phone/email.
- Add PHP enums for `users.status`, role grant status.
- Policies needed for Student, Guardian, StudentEnrollment, Announcement, and every new module.
- `hasPermission` memoization (per-request cache or eager-loaded set).
