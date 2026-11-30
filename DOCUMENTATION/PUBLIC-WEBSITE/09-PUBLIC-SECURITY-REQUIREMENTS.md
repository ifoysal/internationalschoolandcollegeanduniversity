# 09 — Public Security & Privacy Requirements

## Public attack surface

| Threat | Control |
| --- | --- |
| Spam inquiries | Honeypot, `throttle`, server-side validation, optional captcha provider hook |
| Stored XSS via CMS | HTML allowlist sanitizer for rich text; `{{ }}` escaping everywhere; no raw `{!! !!}` on user content |
| IDOR / data leak | Public controllers only use published/active scopes; inquiry tracking requires inquiry_no + contact match + rate limit; no sequential IDs exposed |
| CSRF | Laravel VerifyCsrfToken on all POST; SameSite cookies default |
| File abuse | `cms_media`/`cms_documents` mime+size+dims validation, private disk default, public flag explicit, no executable types, checksum stored |
| Open redirect | CTA/menu URL validation: internal = named route or local path only; external requires http(s) + admin warning |
| Session fixation | Existing auth stack; public locale/tracking tokens hashed at rest |
| Enumeration | Generic error messages on track login; uniform 404 for unpublished content |
| DoS | Pagination caps, query indexes, cache of public content, throttle on search |
| Children's data | Minimize collected fields by level (guardian name for school levels); consent checkbox; no DOB/medical/address collection on public forms unless required; privacy policy page CMS-managed |

## Privacy

- `consent_contact` boolean required for follow-up; marketing consent
  separate and optional.
- Data retention: `cms_redirects.hits`, inquiry activities append-only;
  retention policy documented (Phase 10).
- Audit: all CMS publish/approve/inquiry-status changes → `audit_logs`;
  never log passwords/OTPs/tokens.
- Sensitive masking: phone/email masked in admin lists where policy says.

## Authorization

- Public routes: no auth, scoped queries only.
- Admin website routes: `permission:website.*` + Policies enforcing
  institution scope (multi-tenant ready via `institution_id`).
- Student/parent portals (future): unchanged ERP auth; service directory
  shows only links to routes the current user could access — computed
  server-side, hidden (not just disabled) when unauthorized.
