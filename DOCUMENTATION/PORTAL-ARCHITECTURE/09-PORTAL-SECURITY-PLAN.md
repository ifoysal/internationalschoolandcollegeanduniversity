# 09 — Portal Security Plan

Status: **Proposed**, layered on existing controls. Existing strengths: permission middleware, `CampusScopeService`, 2 policies, login throttling, login history, forced password change, audit log.

## 1. Layered authorization (enforce in this order, every request)

1. **Authentication** — session guard, `users.status=active`, `password.changed` gate.
2. **Role context** — `portal.context` middleware validates active role grant (window, non-revoked).
3. **Permission** — `permission:` middleware per route (`module.resource.action`, OR within a route only when intentional).
4. **Data scope** — campus (`CampusScopeService`), department (new `DepartmentScopeService`), class/assignment, relationship (guardian/student, teacher/class, driver/vehicle).
5. **Object policy** — Policies per resource (`StudentPolicy`, `GuardianPolicy`, `FeeInvoicePolicy`…) for show/update/delete.
6. **Workflow state** — status transition maps; posted journals/published results immutable (reversal only).

## 2. Known vulnerabilities to fix (from audit)

| # | Issue | Fix |
|---|---|---|
| S1 | `syncRoles` hard-deletes grants; can grant `super_admin` | ends_on revocation; restrict assignable roles by grantor scope; audit each change |
| S2 | `CheckPermission` has no resource scope; most controllers lack Policies | add `scope.*` middleware + policies per module; code-review checklist item |
| S3 | `UserController::index` post-filter breaks pagination & may leak counts | move scope filter into query (`whereHas`/`whereIn` on user ids) |
| S4 | `hasPermission` N+1 | per-request memoization or cached permission set |
| S5 | Parent role has 0 perms; guardians/students never get accounts | linking workflow + verified `student_guardians` gate |
| S6 | `user_roles.department_id` no FK; dept scope ignored | migration + service |
| S7 | `user_sessions`/`user_verifications` dead | implement session registry (list/revoke) & OTP service or drop |
| S8 | No password reset routes | implement forgot/reset (broker already configured) |
| S9 | statuses are free strings | PHP enums |
| S10 | `users` may have neither phone nor email | require ≥1 identifier |

## 3. Portal-specific rules

- **Role switching**: only active grants listed; switch audited (`auth.role_switch`); never expands permissions (union already fixed by grants).
- **Campus/department switcher**: validate assignment server-side; store in session; revalidate on sensitive ops; audit `auth.context_switch`.
- **Parent/Guardian**: child list = `student_guardians` where `verified_at NOT NULL` and (`ends_on` null/future); `can_pay` gates payment actions; per-child permissions may differ — never a single "parent sees all" flag.
- **Teacher/Faculty**: class scope via `teacher_*_assignments`; unassigned class IDs → 404/403 (prefer 404 to avoid enumeration? — choose 403 + audit for staff portals per policy; students/parents get 403 consistently).
- **Student**: `students.user_id` self-scope only; cannot edit academic results/attendance.
- **Cashier**: `payments.record` only; refund/adjust require separate perms + workflow.
- **Payroll/HR**: salary fields permission-gated (`payroll.view`); payslips self-only for staff.
- **Driver/Warden/Reception**: minimal PII — dedicated serializers/field whitelists, not full student/employee models.
- **Auditor**: read-only role — deny all non-GET via middleware or per-route audit.
- **Documents/files**: never public predictable URLs; serve via authorized controller or signed routes; `file_uploads` registry already exists — enforce ownership/permission checks on download.

## 4. Transport & session security

- HTTPS only in production; `Secure`, `HttpOnly`, `SameSite=Lax` session cookie; regenerate on login (already) and privilege change (role switch → `session()->regenerate()` recommended).
- Login throttle exists; extend to OTP/reset endpoints; device fingerprint optional later.
- `user_sessions` populate on login, revoke on logout/password change/role revoke; "active sessions" UI in profile.
- 2FA: schema ready; implement TOTP in Phase 9 hardening (optional per user).

## 5. Audit requirements

Audit (`App\Support\Audit::record`) on: logins (done), role grant/revoke/switch, campus/dept context switch, admissions decisions, marks/results changes, payments/refunds/journals, payroll approve, certificates issued, permission changes, document downloads of sensitive types, support escalation, data exports. Never log passwords/OTPs/secrets/tokens.

## 6. Testing security (feeds doc 10)

Cross-campus IDOR tests, parent-child isolation, teacher unassigned-class, cashier refund denial, self-approval denial, role-switch non-escalation, expired-grant denial, suspended user, direct-URL access to hidden-menu routes.
