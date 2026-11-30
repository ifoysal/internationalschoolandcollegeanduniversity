# 04 — Database Dictionary

**Status:** Phase 1 core tables documented. Extended per module as implemented.

Conventions: all IDs are ULID `CHAR(26)`; timestamps `created_at`/`updated_at`
DATETIME; money columns (none in Phase 1) will be `BIGINT` poisha; `*_by` columns
are nullable ULID actor references without FK (actor may be system).

## institutions

One legal institution. Root tenant boundary for campus-scoped data.

| Column | Type | Notes |
| --- | --- | --- |
| id | char(26) PK | ULID |
| name_en / name_bn | varchar(191) | bilingual name |
| eiin | varchar(50) NULL UK | Bangladesh EIIN identifier |
| registration_no | varchar(100) NULL | institutional registration |
| logo_path | varchar(500) NULL | file_uploads path |
| status | varchar(30) | active, suspended, closed |

## campuses

Physical/administrative units under one institution.

| Column | Type | Notes |
| --- | --- | --- |
| id | char(26) PK | |
| institution_id | char(26) FK→institutions | |
| code | varchar(30) | unique per institution |
| name_en / name_bn | varchar(191) | |
| type | varchar(30) | school, college, university, mixed |
| address / phone | varchar/text | |
| principal_user_id | char(26) NULL FK→users | campus head |
| status | varchar(30) | |

## buildings / rooms

Physical infrastructure per campus.

| Table | Key columns | Constraints |
| --- | --- | --- |
| buildings | campus_id FK, name, code | UK(campus_id, code) |
| rooms | building_id FK, floor_no int, room_no, type, capacity int | UK(building_id, room_no); type: classroom, lab, hall, office |

## institution_settings / campus_settings

Key-value configuration per scope; `is_encrypted` flags values stored encrypted.
UK(scope_id, key).

## users

Central identity. One row per person regardless of role count.

| Column | Type | Notes |
| --- | --- | --- |
| id | char(26) PK | ULID — never sequential |
| institution_id | char(26) NULL FK | NULL reserved for system accounts |
| phone | varchar(30) NULL UK | login identifier |
| email | varchar(191) NULL UK | login identifier |
| password | varchar(255) | bcrypt |
| phone_verified_at / email_verified_at | timestamp NULL | |
| status | varchar(30) | active, suspended, disabled |
| must_change_password | bool | forced rotation flag |
| two_factor_secret | text NULL | encrypted TOTP secret |
| last_login_at | timestamp NULL | |

Indexes: UK(phone), UK(email), IX(institution_id, status).

## user_profiles

1:1 person profile.

| Column | Type | Notes |
| --- | --- | --- |
| id | char(26) PK | |
| user_id | char(26) FK UK | |
| full_name_en / full_name_bn | varchar(191) | |
| gender | varchar(20) NULL | |
| date_of_birth | date NULL | |
| photo_path | varchar(500) NULL | |
| preferred_locale | varchar(10) | en, bn |

## roles / permissions / role_permissions

RBAC catalog. `permissions.key` format `module.resource.action`.

| Table | Key columns | Constraints |
| --- | --- | --- |
| roles | institution_id NULL FK, key, name, name_bn, is_system bool | UK(institution_id, key); NULL institution = system role |
| permissions | key UK, module, description | |
| role_permissions | role_id FK, permission_id FK | composite PK(role_id, permission_id) — pure pivot |

## user_roles

> Written via the `UserRole` model (`UserRole::create`/`updateOrCreate`), never
> `belongsToMany` attach/sync — the ULID `id` has no DB default.

Role assignment with optional scope window.

| Column | Type | Notes |
| --- | --- | --- |
| id | char(26) PK | |
| user_id / role_id | char(26) FK | |
| campus_id | char(26) NULL FK | role limited to campus |
| department_id | char(26) NULL | FK added when departments exist |
| starts_on / ends_on | date NULL | active window |

IX(user_id, role_id), IX(campus_id).

## user_campus_assignments

Explicit campus data-scope grants.

| Column | Type | Notes |
| --- | --- | --- |
| id | char(26) PK | |
| user_id / campus_id | char(26) FK | UK(user_id, campus_id) |
| access_level | varchar(30) | member, manager, admin |

## user_sessions / login_histories

Session registry for revocation; login audit trail.

| Table | Key columns | Notes |
| --- | --- | --- |
| user_sessions | user_id FK, session_id, ip, user_agent, device_name, last_activity_at, revoked_at | IX(user_id, revoked_at) |
| login_histories | user_id FK, ip, user_agent, logged_at, status, reason | IX(user_id, logged_at) |

## user_verifications

OTP / verification codes (hashed, expiring, single-use).

| Column | Type | Notes |
| --- | --- | --- |
| user_id | char(26) FK | IX(user_id, channel) |
| channel | varchar(20) | phone, email |
| code_hash | varchar(255) | never store raw OTP |
| expires_at / consumed_at | timestamp | |

## audit_logs

Append-only audit trail. No `updated_at`; application has no update/delete path.

| Column | Type | Notes |
| --- | --- | --- |
| actor_id | char(26) NULL | user or system |
| action | varchar(100) | e.g. admission.approve |
| subject_type / subject_id | varchar/char(26) | polymorphic target |
| campus_id | char(26) NULL FK | scope context |
| old_values / new_values | json NULL | diff snapshot |
| reason | text NULL | mandatory for corrections |
| request_id | varchar(64) NULL | trace id |
| ip | varchar(45) NULL | |
| created_at | timestamp | only timestamp column |

IX(actor_id, created_at), IX(subject_type, subject_id), IX(campus_id, created_at).

## file_uploads

Central private-file registry; all uploads get a row before use.

| Column | Type | Notes |
| --- | --- | --- |
| uploader_id | char(26) NULL FK | |
| disk / path | varchar | local private disk default |
| original_name / mime_type | varchar | |
| size_bytes | bigint | |
| checksum | char(64) | sha256 |
| visibility | varchar(20) | private, public |
| meta | json NULL | |
| deleted_at | timestamp NULL | soft delete allowed (non-financial) |

## Deferred tables (planned, not yet created)

`user_department_assignments`, `student_profiles`, `employee_profiles`,
`guardian_profiles` — created with their owning modules (Phases 4/8) so foreign
keys reference real tables. `user_roles.department_id` FK follows then.
