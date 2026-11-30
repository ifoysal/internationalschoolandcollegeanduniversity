# 07 — Portal Workflow Matrix

Status: **Proposed**. Workflows are per-module; this doc defines the shared engine + baseline transition maps. Implement engine in Phase 3/4 (`app/Services/Workflow`, `app/Models/Workflow*`), populate per module phase.

## 1. Shared approval/workflow engine

Tables (new, ULID): `workflow_definitions` (key, module, version, is_active), `workflow_steps` (definition_id, step_order, approver_permission/role, sla_hours), `workflow_instances` (definition_id, subject_type/id, initiated_by, campus_id, status, current_step), `workflow_actions` (instance_id, actor_id, action[submit/approve/reject/request_change/reassign/cancel], comment, acted_at).

Rules:
- Transitions enforced in a `WorkflowService` — never by raw status writes from controllers.
- Maker–checker: `initiated_by` cannot approve own instance unless policy flag `allow_self_approval` (audited).
- Every transition writes `audit_logs` + notifies next approver via notification service.
- Statuses as PHP enums per module (e.g. `AdmissionApplicationStatus`, `PaymentStatus`) with explicit transition maps.

## 2. Baseline workflows

| Workflow | Initiator | Steps | Key permissions |
|---|---|---|---|
| Admission decision | admission_officer | review → interview/test → committee approve → offer | admissions.manage, admissions.approve |
| Student transfer | registrar | request → approve → execute → archive history | enrollments.manage, transfers.approve |
| Attendance correction | teacher/staff | request → class teacher/HOD approve | attendance.correct + approve |
| Marks submission | teacher | draft → submit → verify → moderate → approve → publish | marks.enter/.verify/.moderate, results.approve/.publish |
| Result publication | exam_controller | batch approve → publish (scheduled or immediate) | results.publish |
| Fee adjustment | accounts | request → finance approve → post | fees.adjust, fees.approve |
| Refund | cashier/accountant request | verify → approve → disburse record | fees.refund, payments.approve |
| Expense | dept/staff | submit → approve (amount-tiered) → pay | expenses.*, approvals |
| Journal post/reversal | accountant | draft → post (checker) ; reverse = separate perm + reason | journal.post/.reverse |
| Leave | staff/teacher | apply → supervisor approve → HR record | leave.apply/.approve |
| Payroll | payroll_officer | generate → review → approve → publish payslips | payroll.process/.approve |
| Inventory requisition | dept | request → inventory approve → store issue | requisitions.*, inventory.approve |
| Purchase order | procurement | requisition → approve → PO → delivery | procurement.*, po.approve |
| Document/certificate issue | registrar | request → verify → issue → deliver | documents.issue |
| Role/permission grant | admin | request → super/institution approve | users.manage, roles.manage (restricted grantors) |
| Support ticket | any user | create → assign → respond → resolve → close | support.* |

## 3. Cross-cutting rules

- Financial & academic-publish workflows require ≥2 distinct actors by default.
- All workflow lists filterable by `initiated_by me` / `assigned to me` / `campus scope`.
- Rejection requires comment; cancellation allowed by initiator before approval; post-approval changes only via reversal/correction workflow (AGENTS.md immutability rule).
- Notifications at each transition; digest option later.
