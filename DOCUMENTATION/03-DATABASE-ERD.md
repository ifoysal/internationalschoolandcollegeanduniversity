# 03 — Database ERD

**Status:** Core-phase ERD. Module ERDs are added as each phase lands.
Notation: `PK` primary key (ULID CHAR(26) unless noted), `FK` foreign key,
`UK` unique, `IX` index. All tables have `created_at`/`updated_at` unless noted;
`created_by`/`updated_by` nullable ULID actor columns are added on mutable tables.

## Phase 1 — Organization & Identity core

```mermaid
erDiagram
    institutions ||--o{ campuses : has
    institutions ||--o{ institution_settings : has
    campuses ||--o{ buildings : has
    campuses ||--o{ campus_settings : has
    buildings ||--o{ rooms : has
    institutions ||--o{ users : employs
    users ||--|| user_profiles : has
    users ||--o{ user_roles : holds
    users ||--o{ user_campus_assignments : granted
    users ||--o{ user_sessions : owns
    users ||--o{ login_histories : has
    users ||--o{ user_verifications : has
    users ||--o{ audit_logs : actor
    users ||--o{ file_uploads : uploads
    roles ||--o{ user_roles : assigned
    roles ||--o{ role_permissions : grants
    permissions ||--o{ role_permissions : granted
    campuses ||--o{ user_roles : scopes
    campuses ||--o{ user_campus_assignments : scopes
    campuses ||--o{ audit_logs : scopes

    institutions {
        ulid id PK
        string name_en
        string name_bn
        string eiin UK
        string registration_no
        string logo_path
        string status
    }
    campuses {
        ulid id PK
        ulid institution_id FK
        string code
        string name_en
        string name_bn
        string type
        string address
        string phone
        ulid principal_user_id FK
        string status
    }
    buildings {
        ulid id PK
        ulid campus_id FK
        string name
        string code
    }
    rooms {
        ulid id PK
        ulid building_id FK
        int floor_no
        string room_no
        string type
        int capacity
    }
    users {
        ulid id PK
        ulid institution_id FK
        string phone UK
        string email UK
        string password
        timestamp phone_verified_at
        timestamp email_verified_at
        string status
        bool must_change_password
        text two_factor_secret
        timestamp last_login_at
    }
    user_profiles {
        ulid id PK
        ulid user_id FK,UK
        string full_name_en
        string full_name_bn
        string gender
        date date_of_birth
        string photo_path
        string preferred_locale
    }
    roles {
        ulid id PK
        ulid institution_id FK
        string key
        string name
        string name_bn
        bool is_system
    }
    permissions {
        ulid id PK
        string key UK
        string module
        string description
    }
    role_permissions {
        ulid role_id PK,FK
        ulid permission_id PK,FK
    }
    user_roles {
        ulid id PK
        ulid user_id FK
        ulid role_id FK
        ulid campus_id FK
        ulid department_id
        date starts_on
        date ends_on
    }
    user_campus_assignments {
        ulid id PK
        ulid user_id FK
        ulid campus_id FK
        string access_level
    }
    user_sessions {
        ulid id PK
        ulid user_id FK
        string session_id
        string ip
        string user_agent
        string device_name
        timestamp last_activity_at
        timestamp revoked_at
    }
    login_histories {
        ulid id PK
        ulid user_id FK
        string ip
        string user_agent
        timestamp logged_at
        string status
        string reason
    }
    user_verifications {
        ulid id PK
        ulid user_id FK
        string channel
        string code_hash
        timestamp expires_at
        timestamp consumed_at
    }
    audit_logs {
        ulid id PK
        ulid actor_id FK
        string action
        string subject_type
        string subject_id
        ulid campus_id FK
        json old_values
        json new_values
        string reason
        string request_id
        string ip
        timestamp created_at
    }
    file_uploads {
        ulid id PK
        ulid uploader_id FK
        string disk
        string path
        string original_name
        string mime_type
        bigint size_bytes
        string checksum
        string visibility
        json meta
        timestamp deleted_at
    }
    institution_settings {
        ulid id PK
        ulid institution_id FK
        string key
        text value
        bool is_encrypted
    }
    campus_settings {
        ulid id PK
        ulid campus_id FK
        string key
        text value
        bool is_encrypted
    }
```

### Key constraints (Phase 1)

| Rule | Enforcement |
| --- | --- |
| One campus code per institution | `UNIQUE(institution_id, code)` |
| One building code per campus | `UNIQUE(campus_id, code)` |
| One room number per building | `UNIQUE(building_id, room_no)` |
| One phone/email per user | `UNIQUE` nullable columns |
| One profile per user | `UNIQUE(user_id)` |
| One role key per institution | `UNIQUE(institution_id, key)` (app-enforced for system roles) |
| One permission per key | `UNIQUE(key)` |
| One role↔permission pair | composite PK `(role_id, permission_id)` — pure pivot, no surrogate id |
| One campus grant per user | `UNIQUE(user_id, campus_id)` |
| One setting key per scope | `UNIQUE(scope_id, key)` |
| Audit append-only | no `updated_at`; no update/delete code paths |

`user_roles.department_id` is a plain ULID column until `departments` exists in
the academic phase; a follow-up migration adds the FK.

## Phase 2+ module ERDs

Added per phase: academic/curriculum (Phase 3), people/admission/enrollment
(Phase 4), attendance (Phase 6), exams/results (Phase 6), finance/accounting
(Phase 7), HR/payroll (Phase 8), operations (Phase 9), communication/CMS/docs
(Phase 10). The full target schema is specified in the master prompt Part 2 and
will be expanded here as each migration lands — never documented ahead of code.
