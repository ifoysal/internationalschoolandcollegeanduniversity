# 07 — Admission Conversion Workflow

## Funnel

```
Discover (program/level/campus pages)
  → Inquiry (request-information / apply / contact)
  → Lead record (admission_inquiries, status=new)
  → Admission office follow-up (assign, call, counseling)
  → Application (future ERP Phase 4 engine — NOT built here)
  → Enrollment (future)
```

**Hard rule:** the public site never creates students, applications, or
admission decisions. It captures and routes inquiries only.

## Inquiry capture

`admission_inquiries` fields per §11.1 of the brief. Every submission:

1. Form Request validation (EN/BN error messages via lang files).
2. Honeypot field + `throttle:5,10` + optional reCAPTCHA-ready hook
   (provider config later — never fake verification).
3. UTM/referrer capture server-side.
4. `inquiry_no` generated (e.g. `INQ-2026-000123`) — never sequential-exposed
   as guessable ID; ULID remains PK.
5. `inquiry_activities` row: `created` event with IP/agent meta.
6. Optional notification job to admission office (queued; only claims
   delivery on provider confirmation).

## Lead state machine

```
new → contacted → follow_up → counseling → application_started
    → application_submitted → qualified → admitted
branches: rejected | not_interested | closed (terminal)
```

Transitions enforced in `App\Actions\Inquiries\TransitionInquiry` with
allowed-transition map; every transition writes `inquiry_activities` +
`audit_logs` entry. No automatic conversion to admitted.

## Campus visit booking

`campus_visit_requests`: visitor picks campus → available date/slot from
`campus_visit_slots` (new small table or settings-driven availability —
decide Phase 5) → submit → `requested`. Staff (`website.visits.manage`)
confirms/reschedules/rejects; visitor notified via email/SMS job when
providers configured. Unavailable slots rejected server-side.

## Application tracking (interim, pre-ERP-Phase-4)

Since no application engine exists yet:

- `/application/track` accepts `inquiry_no` + registered phone/email →
  shows inquiry status timeline (received → contacted → …) from
  `inquiry_activities`.
- Returns minimal public-safe data only (status, dates, campus name).
- When Phase 4 ships, this endpoint extends to application numbers with
  secure expiring tokens — design the token column now
  (`tracking_token_hash`, `tracking_token_expires_at`) on inquiries.

## Notifications

Channels: email (Laravel mail, provider-agnostic), SMS hook (provider TBD —
no fake sends), in-app for staff. Templates EN/BN. Queued via
`ShouldQueue` jobs; failures logged, never silently swallowed.
