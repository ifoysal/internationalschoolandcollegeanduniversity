# 04 — Portal Route Map

Status: **Proposed**. Existing routes preserved; new groups added per portal phase. All groups: `web` middleware + `auth` + `password.changed`; admin-type groups add `locale`-independent permission middleware per route.

## 1. Existing routes (keep)

- Public: `/`, `/about`, `/programs*`, `/campuses*`, `/announcements*`, `/contact`, `/locale/{locale}`
- Auth: `/login`, `/logout`, `/change-password`, `/dashboard`
- Admin: `/admin/*` (114 total routes incl. public) — becomes the **Super Admin portal**; `/admin/dashboard` and `/dashboard` consolidated.

## 2. Proposed route groups

Registered in `bootstrap/app.php` via `then:` callback or a `routes/portals.php` loaded alongside `web.php` (Laravel 13: add `then: function () { Route::middleware('web')->group(base_path('routes/portals.php')); }` — verify exact API at implementation time; simplest is a second `Route::group` file included from `web.php`).

Naming convention: `{portal}.{resource}.{action}`; prefix = portal slug.

| Prefix | Name | Authz | Phase |
|---|---|---|---|
| `/institution` | `institution.*` | `permission:` per route + institution scope | 4 |
| `/campus` | `campusportal.*` (avoid clash w/ `admin.campuses`) | campus scope = assigned campuses | 4 |
| `/principal`, `/vice-principal` | `principal.*`, `vp.*` | academic oversight perms | 4 |
| `/vice-chancellor`, `/director`, `/hod`, `/academic` | respective | conditional on university structure | 4/9 |
| `/registrar` | `registrar.*` | registrar bundle | 4 |
| `/admission` | `admission.*` | admissions.* | 5 |
| `/examination`, `/results` | `exam.*`, `results.*` | exam/marks/results perms | 5 |
| `/teacher`, `/faculty` | `teacher.*` | self/assigned scope | 5 |
| `/accounts`, `/accountant`, `/cashier`, `/finance` | finance portals | fee/account perms | 6 |
| `/hr`, `/payroll` | hr/payroll | hr/payroll perms | 6 |
| `/student` | `student.*` | `students.self` implicit via `students.user_id` | 7 |
| `/parent`, `/guardian` | `parent.*` | guardian relationship scope | 7 |
| `/alumni` | `alumni.*` | alumni status | 7 (optional) |
| `/library` | `library.*` | library perms | 8 |
| `/transport`, `/driver` | `transport.*`, `driver.*` | transport perms + assignment | 8 |
| `/hostel`, `/warden`… → `/hostel/warden` | hostel portals | hostel perms + assignment | 8 |
| `/reception` | `reception.*` | reception perms | 8 |
| `/inventory`, `/store`, `/procurement` | ops portals | respective perms | 8 |
| `/support` | `support.*` | support perms; all users can create tickets | 8/9 |
| `/staff` | `staff.*` | employee self-scope | 8/9 |
| `/auditor` | `auditor.*` | read-only audit/report perms | 9 (optional) |

## 3. Middleware stack per group

```
web → auth → password.changed → portal.context (NEW: resolves active role/campus/dept)
     → permission:{keys} per route → (controller) Policy/scope checks
```

New middleware:
- `portal.context` — validates session `portal.active_role_id` against active grants; loads campus/department context; aborts 403 on stale context.
- `scope.campus:{param}` / `scope.department` — optional resource-binding helpers for show/update routes (resolve model → check `CampusScopeService::canAccess`).

## 4. Portal entry & switching

- `GET /portal/select` — role/workspace picker (shown when >1 active role).
- `POST /portal/switch` — validate grant, set session context, audit `auth.role_switch`, redirect to portal dashboard.
- `GET /portal/context/campus` — campus switcher endpoint (only if >1 authorized campus).
- Login redirect: `AuthenticatedSessionController` → `PortalResolver::defaultRouteFor($user)` instead of hardcoded `dashboard`.
- Keep `/dashboard` as generic fallback → redirect to resolved portal.

## 5. Route protection rules

- No portal route reachable without its permission middleware — hidden nav is cosmetic only.
- ULID route params (`{student}`, `{application}`) — implicit binding + Policy/scope check; no sequential IDs.
- API routes (`routes/api.php`) deferred to reporting/integration phase; when added, same permission+scope enforcement via Sanctum/token abilities (decision pending — session auth may suffice for Phase 1–9).
