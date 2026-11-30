# 05 — Portal Dashboard Specification

Status: **Proposed**. Standard per master prompt §8; per-portal KPI lists live in each portal's section of docs 02/03 and will be finalized per phase.

## 1. Dashboard contract

Every portal dashboard view receives a uniform view-model:

```php
[
  'portal'        => PortalDefinition (key, title_en/bn, family, layout),
  'kpis'          => [ ['key','label','value','delta?','icon','tone','route?'] ],
  'tasks'         => pending approvals / action items (workflow queue),
  'notifications' => latest unread (top 5),
  'activity'      => recent audit/domain events in scope,
  'upcoming'      => calendar events / deadlines / exams,
  'charts'        => [ ['type'=>'bar|line|donut','labels'=>[],'datasets'=>[]] ],
  'quickActions'  => [ ['label','icon','route','permission']] ,
  'alerts'        => urgent items (overdue, missing marks, low stock …),
  'context'       => active role, campus, department, academic year,
]
```

Built by `App\Services\Dashboards\{Portal}Dashboard` classes (one per portal family/role) returning this array; Blade renders via shared `components.portal.*` widgets. Widgets never query outside the user's permission+scope — each dashboard service uses the same scope services as controllers.

## 2. Required sections (all portals)

1. **Welcome header** — user name (locale), role badge, campus/department context badge, current academic year/term.
2. **KPI row** — 3–6 cards, real counts only.
3. **Attention queue** — pending approvals/tasks assigned to me.
4. **Notifications** — unread preview + link to full center.
5. **Recent activity** — scoped audit feed.
6. **Upcoming** — events/exams/deadlines.
7. **Charts** — only where data exists and is meaningful.
8. **Quick actions** — permission-filtered.
9. **Alerts** — exceptions requiring action.

## 3. Per-portal KPI baseline (from master prompt §9 — condensed)

| Portal | KPIs (real data only) |
|---|---|
| Super Admin | campuses, active students, employees, admissions pipeline, fee collection, pending approvals, system alerts, failed jobs |
| Institution Admin | campus comparison, students, admissions, staff, academic progress, fee summary, pending decisions |
| Campus Admin | campus students, new admissions, attendance %, staff present, pending tasks, fee collection, upcoming exams, notices |
| Principal | enrolled students, class attendance, teacher attendance, performance trend, exam readiness, admission progress, approvals, discipline alerts |
| VP | daily attendance, classes needing attention, teacher availability, pending tasks, exam deadlines, discipline cases |
| VC | enrollment, dept/faculty performance, admission, research, exam completion, graduation pipeline, exec decisions |
| Registrar | registrations, transcripts/certificates pending, graduation eligibility, record corrections, approvals |
| Academic Admin | active years, classes/sections, programs, course allocation, timetable status, pending setup |
| Admission Officer | new inquiries, follow-ups due, applications, incomplete, docs pending, interviews, decisions pending |
| Admission Manager | inquiries, conversion, campus-wise apps, officer performance, follow-ups, target progress |
| Exam Controller | schedule, active exams, marks submission %, missing marks, moderation queue, approval queue, publication status |
| Exam Officer | upcoming exams, candidates, schedules, room allocation, admit cards, marks collection |
| Result Processing | marks received, missing, pending moderation, calc status, approval status |
| Teacher | today's classes, timetable, subjects, attendance pending, assignments, homework, assessment deadlines, student alerts |
| Faculty | lectures, courses, registered students, course progress, assessment deadlines, research, advising |
| HOD | dept enrollment, faculty assignments, course coverage, student progress, dept performance, approvals |
| Accounts Manager | receivables, collections, outstanding, pending reconciliation, fee collection, expenses, refunds, journal approvals |
| Accountant | daily collections, pending verification, outstanding invoices, payments, expenses, reconciliation |
| Cashier | today's transactions, cash collection, digital payments, pending receipts, shift summary |
| Finance Controller | revenue, expenditure, budget utilization, cash flow, outstanding, exceptions |
| HR Manager | employees, active staff, attendance, leave requests, recruitment, payroll status, contract expiry |
| HR Officer | assigned tasks, pending docs, attendance corrections, leave apps, onboarding |
| Payroll Officer | period, pending calc, attendance exceptions, deductions, approval status |
| Student | identity/class/campus, today's timetable, attendance %, progress, upcoming exams, pending fees, recent results, notices, assignments |
| Parent | linked children, per-child attendance/progress/exams/fees, notices, teacher comms, meetings |
| Alumni | profile, graduation info, events, careers, notices |
| Librarian | books, available, issued, overdue, pending returns, reservations |
| Library Assistant | today's issues/returns, reservations, overdue alerts |
| Transport Mgr/Officer | vehicles, routes, assignments, registrations, maintenance, driver availability / route ops, requests, complaints |
| Driver | vehicle, today's route, stops, trip schedule, notices |
| Hostel Mgr/Warden | beds total/occupied/available, allocations, fees, maintenance / residents, check-in, visitors, complaints, incidents |
| Reception | today's visitors, appointments, inquiries, requests, directory |
| Inventory Mgr/Storekeeper | items, stock, low-stock, requisitions, POs, assets / receipts, pending issues, low stock, transfers |
| Procurement | purchase requests, quotations, POs, supplier activity |
| Support | open/assigned/urgent tickets, pending responses, resolution stats |
| Staff | profile, today's attendance, leave balance, events, tasks, announcements |
| Auditor | audit assignments, pending reviews, financial summaries, compliance findings |

## 4. Data rules

- KPIs computed with the same `CampusScopeService`/relationship scopes as controllers — never raw `Model::count()`.
- Cache expensive aggregates ≤ 5 min, keyed by user scope signature; invalidate on relevant writes.
- Empty state ≠ zero: distinguish "no data" from "no permission" (permission-gated widgets simply don't render).
- Bangla labels via `__()`; digits localized at render only.
