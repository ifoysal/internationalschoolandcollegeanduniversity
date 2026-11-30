# Institutional ERP — SRS, Schema, ERD, Structure & Master Prompt

*Bangladesh School, College & University Management ERP · Laravel 13 · Multi-campus · Bangla + English*

Prepared for Nothibazar. This document has five parts: (1) Software Requirements Specification, (2) Database schema, (3) Entity relationship diagrams, (4) Folder structure, (5) Refined master prompt.

## Part 1 — Software Requirements Specification (SRS)

### 1.1 Purpose and scope

This SRS defines a single-institution, multi-campus education ERP covering school (KG–10), college (XI–XII), university (credit/semester) and international curricula (Cambridge, Pearson Edexcel, IB). One central database, one identity system, one finance ledger, campus-scoped operations.

Out of scope for v1: SaaS multi-tenancy and subscription billing (kept possible through `institution_id` on root tables), native mobile apps (API is provided), LMS video hosting.

### 1.2 Definitions

- **Identity**: a person (`users` + profile). **Enrollment**: a student's academic participation in one year/program/class.
- **Scope**: campus, department, class or record set a role may touch. **Permission** says what; **scope** says where.
- **Poisha**: integer smallest BDT unit (1 BDT = 100 poisha). All money is stored as BIGINT poisha.

### 1.3 Stakeholders and user classes

| Class | Needs |
| --- | --- |
| Super Admin / Institution Admin | Global configuration, roles, audit |
| Campus Admin / Principal / Vice Principal / Registrar | Campus operations, approvals |
| Academic Admin, Examination Controller | Curriculum, exams, results |
| Admission Officer, Receptionist | Applications, enquiries |
| Accountant, Accounts Admin | Fees, ledger, reconciliation |
| HR Manager | Staff, payroll |
| Librarian, Transport, Hostel, Inventory managers | Operational modules |
| Teacher / Faculty | Assigned classes, attendance, marks, homework |
| Student | Self-service |
| Parent / Guardian | Linked children only |
| Public visitor / applicant | Website, apply, track, verify certificate |

### 1.4 Operating environment and constraints

- Laravel 13, PHP 8.3+, MySQL 8 (InnoDB, utf8mb4), Nginx + PHP-FPM, Ubuntu LTS.
- Frontend: raw Blade, Bootstrap 5, vanilla JS, static assets. No SPA framework, no Node build pipeline.
- ULID primary keys, BIGINT poisha money, Asia/Dhaka display timezone (stored UTC), Bangla/English UI.
- Queue and cache: database driver first, Redis optional.
- PDF: mPDF with embedded Noto Sans Bengali. Excel: Laravel Excel. QR: Endroid.
- Every package must be verified for Laravel 13 and PHP 8.3 compatibility before install.

### 1.5 Functional requirements

IDs are stable so they can be traced into tests. Priority: **M** must, **S** should, **C** could.

#### FR-ORG Institution and campus

- FR-ORG-01 (M) Manage institution profile, EIIN/board identifiers, branding.
- FR-ORG-02 (M) Manage campuses, buildings, floors, rooms, labs; campus code unique per institution.
- FR-ORG-03 (M) Configurable hierarchy: faculty/school, department, program, level, class/semester, section.
- FR-ORG-04 (M) Consolidated reports aggregate only authorized campuses.

#### FR-AUTH Identity, authentication, authorization

- FR-AUTH-01 (M) One `users` identity can hold several roles and portals.
- FR-AUTH-02 (M) Login by phone or email with password; throttling; lockout; forced password change.
- FR-AUTH-03 (M) OTP verification and password reset via SMS/email provider adapter.
- FR-AUTH-04 (S) Optional TOTP two-factor authentication.
- FR-AUTH-05 (M) Session list and revocation; login history.
- FR-AUTH-06 (M) Permissions named `module.resource.action`; role-to-permission mapping.
- FR-AUTH-07 (M) Data scope evaluated in every Policy: campus, department, assigned class/subject, linked student.
- FR-AUTH-08 (M) Parent link requires verified, explicit guardian relationship; IDs are never trusted from URLs.

#### FR-ACA Academic and curriculum

- FR-ACA-01 (M) Academic years, terms, semesters, calendars, holidays.
- FR-ACA-02 (M) Curricula and versions (NCTB, Cambridge, Pearson, IB, University) independent of campus.
- FR-ACA-03 (M) Subjects, groups, combinations, curriculum-subject mapping, prerequisites, credits.
- FR-ACA-04 (M) Assessment schemes and versioned grading scales with effective dates.
- FR-ACA-05 (M) Promotion and graduation policies, configurable per program.
- FR-ACA-06 (M) Closing an academic year never removes history.
- FR-ACA-07 (S) Timetable with room and teacher clash detection.

#### FR-ADM Admission

- FR-ADM-01 (M) Admission sessions, circulars, public application form, application fee.
- FR-ADM-02 (M) Unguessable application reference plus second factor for tracking.
- FR-ADM-03 (M) Document upload (private storage), review, correction request.
- FR-ADM-04 (M) Tests, interviews, merit list, waiting list, quota and scholarship eligibility.
- FR-ADM-05 (M) State machine: draft, submitted, under\_review, eligible, test\_scheduled, shortlisted, offered, accepted, enrolled, rejected, withdrawn.
- FR-ADM-06 (M) Duplicate candidates go to manual review; never auto-merge by name or phone.
- FR-ADM-07 (M) Approval creates or links student identity, enrollment, admission invoice.

#### FR-SIS Student information

- FR-SIS-01 (M) Permanent student profile with Bangla and English names, separate from enrollments.
- FR-SIS-02 (M) Multiple guardians, emergency contacts, previous education, documents.
- FR-SIS-03 (M) Enrollment history, promotion, retention, campus or program transfer, withdrawal, graduation.
- FR-SIS-04 (M) Status history for every state change with reason and actor.
- FR-SIS-05 (M) Authorized identity merge workflow with audit.
- FR-SIS-06 (S) Medical and disciplinary records restricted to named permissions.

#### FR-ATT Attendance

- FR-ATT-01 (M) Daily and subject attendance sessions; unique per enrollment and session.
- FR-ATT-02 (M) Statuses: present, absent, late, excused, leave, half\_day, not\_applicable.
- FR-ATT-03 (M) Teachers mark only assigned classes; lock after policy window; corrections via approval.
- FR-ATT-04 (M) Staff attendance and leave workflow.
- FR-ATT-05 (S) QR, RFID, biometric via device adapters and import logs.
- FR-ATT-06 (M) Configurable parent notification on absence.

#### FR-EXM Examination and results

- FR-EXM-01 (M) Exam sessions, exams, schedules, subjects, components (written, MCQ, practical, viva, CA).
- FR-EXM-02 (M) Mark entry validated against component maximum; absent and exempt are distinct values.
- FR-EXM-03 (M) Pipeline: entry, teacher submission, review, moderation, calculation, approval, publication.
- FR-EXM-04 (M) Deterministic calculation tied to the grading scale version used; versioned results.
- FR-EXM-05 (M) No publication without an approval record; post-publication change only via correction workflow.
- FR-EXM-06 (M) GPA/CGPA, credits, retake, improvement, probation, graduation eligibility.
- FR-EXM-07 (M) Marksheet, tabulation sheet, transcript generation.

#### FR-FIN Fees, payments, accounting

- FR-FIN-01 (M) Fee types, structures, assignments by campus, year, program, class, student.
- FR-FIN-02 (M) Invoices and items; partial and advance payments; discounts, scholarships, waivers, late fees.
- FR-FIN-03 (M) Payments, allocations and refunds are separate records.
- FR-FIN-04 (M) Cash, bank, cheque, bKash, Nagad, Rocket and gateways behind `PaymentGatewayInterface`.
- FR-FIN-05 (M) Webhook signature check, idempotency key, unique provider + transaction ID, event log.
- FR-FIN-06 (M) Double-entry journals; posting rejected unless debits equal credits.
- FR-FIN-07 (M) Posted records immutable; correction by reversal entries; period locking.
- FR-FIN-08 (M) Cashbook, bankbook, ledger, trial balance, income statement, balance sheet, reconciliation.

#### FR-HR HR and payroll

- FR-HR-01 (M) Employee profiles, contracts, designations, qualifications, documents.
- FR-HR-02 (M) Configurable salary structures and components; payroll run, approval, payslip, accounting posting.
- FR-HR-03 (S) Leave balances, overtime, provident fund, clearance on exit.

#### FR-OPS Library, transport, hostel, inventory

- FR-OPS-01 (S) Library catalog, copies, barcode, issue, return, renewal, reservation, fines.
- FR-OPS-02 (S) Transport vehicles, drivers, routes, stops, allocations, fee integration, GPS adapter.
- FR-OPS-03 (S) Hostel buildings, rooms, beds, allocation, visitors, complaints, fee integration.
- FR-OPS-04 (S) Assets, suppliers, purchase flow, stock movements, stocktake.

#### FR-COM Communication and CMS

- FR-COM-01 (M) Provider-independent SMS and email with templates in Bangla and English, delivery logs, retries.
- FR-COM-02 (M) Notices, events, in-app notifications, communication preferences.
- FR-COM-03 (M) CMS pages, menus, banners, galleries, documents, SEO, sitemap, robots, JSON-LD without code changes.

#### FR-DOC Documents

- FR-DOC-01 (M) Templates for the 22 document types (ID cards, invoice, receipt, admit card, marksheet, transcript, certificates, payslip and others).
- FR-DOC-02 (M) Unique document number, QR verification, issuance record (what, when, by whom).
- FR-DOC-03 (M) Public verification returns only approved fields, never personal or financial data.

#### FR-RPT Reports and API

- FR-RPT-01 (M) Academic, financial, HR, operational reports with campus, year, program, class, date filters; export and print.
- FR-RPT-02 (M) Dashboards read real queries only.
- FR-API-01 (S) Versioned REST `/api/v1` with Sanctum tokens, API Resources, rate limits, permission scopes.

### 1.6 Non-functional requirements

| ID | Requirement |
| --- | --- |
| NFR-SEC-01 | CSRF, XSS escaping, SQL injection safety via Eloquent/bindings, HTML Purifier on rich text |
| NFR-SEC-02 | Private storage, authorized or signed download URLs, MIME and size validation, no executable uploads |
| NFR-SEC-03 | No sequential public IDs; IDOR tests for every portal |
| NFR-SEC-04 | Secrets encrypted; no passwords, OTPs or payment secrets in logs |
| NFR-AUD-01 | Audit log for admissions, merges, transfers, corrections, results, invoices, payments, refunds, journals, payroll, certificates, permission changes |
| NFR-PERF-01 | Typical list and dashboard pages under 1.5 s at 10,000 students; pagination everywhere; no N+1 |
| NFR-PERF-02 | Bulk work (invoice runs, PDFs, SMS, exports) via queues |
| NFR-AVL-01 | Daily DB backup, off-site encrypted copy, monthly restore test; RPO 24 h, RTO 4–8 h |
| NFR-I18N-01 | Bangla and English UI, templates and PDFs; Bengali digits only at presentation |
| NFR-UX-01 | Responsive, no horizontal overflow, accessible labels and contrast |
| NFR-MNT-01 | Modular monolith, Form Requests, Policies, Actions/Services, no business logic in Blade |
| NFR-TST-01 | Unit, feature, integration and security tests; critical-path tests must pass before release |

### 1.7 Business rules

- BR-01 A permanent student identity has many enrollments over time.
- BR-02 Invoice = obligation; payment = money received; allocation = which invoice it settles.
- BR-03 Posted journals cannot be edited or deleted; use reversal.
- BR-04 Published results cannot change without an approved correction and new version.
- BR-05 Teachers see only assigned campus, class and subject.
- BR-06 A guardian sees only linked students with an active, verified relationship.
- BR-07 Closed academic years remain readable.
- BR-08 Grading scale version used must be stored on every calculated result.

### 1.8 External interfaces

SMS gateway adapter, email SMTP/API, bKash/Nagad/Rocket/gateway adapters (verify merchant eligibility and official docs first), optional biometric/RFID/GPS adapters, Bangladesh geo data import from official sources.

### 1.9 Acceptance and traceability

Each FR maps to at least one automated test named after its ID. A feature is done only when migration, model, validation, service, policy, UI, audit, tests and docs all exist.

### 1.10 Risks and assumptions

- Scope is very large; deliver by release gates, not all at once.
- Payment provider onboarding and APIs vary; keep adapters isolated.
- Result and grading rules differ per board; keep them data-driven.
- Assumption: one legal institution; campuses share finance and identity.

## Part 2 — Database schema

### 2.1 Conventions (apply to every table)

- `id` CHAR(26) ULID primary key. Foreign keys use the same type and are named `<entity>_id`.
- Audit columns: `created_at`, `updated_at`, `created_by`, `updated_by`. `deleted_at` only on non-financial, non-historical master data.
- Money: `*_poisha` BIGINT UNSIGNED (or signed where reversals apply). Never FLOAT or DECIMAL for money.
- Status columns are VARCHAR(30) backed by PHP enums plus a CHECK or application-level transition map.
- Campus-scoped tables carry `campus_id` and an index on (`campus_id`, `academic_year_id`, `status`).
- Bilingual fields: `name_en`, `name_bn` (nullable `name_bn`).
- JSON only for genuinely free metadata (`meta`), never for relationships.
- No cascade deletes on academic or financial history; use `RESTRICT`.
- Build migrations per module, in the dependency order of section 2.3.

### 2.2 Schema by module (key columns, constraints, indexes)

Only business-relevant columns are listed; add the standard columns above to all of them.

#### A. Organization and campus

| Table | Key columns | Constraints and indexes |
| --- | --- | --- |
| institutions | name\_en, name\_bn, eiin, registration\_no, logo\_path, status | unique(eiin) nullable |
| campuses | institution\_id, code, name\_en, name\_bn, type (school, college, university, mixed), address, phone, principal\_user\_id, status | unique(institution\_id, code) |
| buildings | campus\_id, name, code | unique(campus\_id, code) |
| rooms | building\_id, floor\_no, room\_no, type (classroom, lab, hall, office), capacity | unique(building\_id, room\_no) |
| institution\_settings, campus\_settings | scope\_id, key, value, is\_encrypted | unique(scope\_id, key) |

#### B. Identity and RBAC

| Table | Key columns | Constraints and indexes |
| --- | --- | --- |
| users | institution\_id, phone, email, password, phone\_verified\_at, email\_verified\_at, status, must\_change\_password, two\_factor\_secret, last\_login\_at | unique(phone), unique(email), both nullable |
| user\_profiles | user\_id, full\_name\_en, full\_name\_bn, gender, date\_of\_birth, photo\_path, preferred\_locale | unique(user\_id) |
| roles | institution\_id, key, name, is\_system | unique(institution\_id, key) |
| permissions | key (`module.resource.action`), module | unique(key) |
| role\_permissions | role\_id, permission\_id | unique(role\_id, permission\_id) |
| user\_roles | user\_id, role\_id, campus\_id nullable, department\_id nullable, starts\_on, ends\_on | index(user\_id, role\_id) |
| user\_campus\_assignments | user\_id, campus\_id, access\_level | unique(user\_id, campus\_id) |
| user\_sessions, login\_histories | user\_id, ip, user\_agent, device, logged\_at, revoked\_at | index(user\_id, logged\_at) |
| user\_verifications | user\_id, channel, code\_hash, expires\_at, consumed\_at | index(user\_id, channel) |

#### C. Academic structure

| Table | Key columns | Constraints and indexes |
| --- | --- | --- |
| academic\_years | institution\_id, name, starts\_on, ends\_on, status (planned, open, closed) | unique(institution\_id, name) |
| academic\_terms | academic\_year\_id, name, kind (term, semester), starts\_on, ends\_on, sequence | unique(academic\_year\_id, sequence) |
| academic\_calendar\_events | campus\_id nullable, academic\_year\_id, title, type, starts\_on, ends\_on | index(campus\_id, starts\_on) |
| faculties | campus\_id, code, name\_en, name\_bn | unique(campus\_id, code) |
| departments | faculty\_id nullable, campus\_id, code, name\_en, name\_bn, head\_employee\_id | unique(campus\_id, code) |
| education\_levels | code, name\_en, category (early\_years, primary, secondary, higher\_secondary, undergraduate, postgraduate) | unique(code) |
| programs | campus\_id, department\_id nullable, education\_level\_id, curriculum\_version\_id, code, name\_en, name\_bn, duration\_terms, total\_credits nullable, status | unique(campus\_id, code) |
| classes | campus\_id, program\_id, education\_level\_id, name\_en, name\_bn, sequence | unique(program\_id, name\_en) |
| sections | class\_id, academic\_year\_id, name, shift\_id nullable, room\_id nullable, capacity | unique(class\_id, academic\_year\_id, name) |
| groups | program\_id, name (science, humanities, business) | unique(program\_id, name) |
| shifts | campus\_id, name, starts\_at, ends\_at | unique(campus\_id, name) |

#### D. Curriculum and assessment configuration

| Table | Key columns | Constraints and indexes |
| --- | --- | --- |
| curricula | code (nctb, cambridge, edexcel, ib, university), name, source\_url | unique(code) |
| curriculum\_versions | curriculum\_id, version, effective\_from, effective\_to, status | unique(curriculum\_id, version) |
| subjects | code, name\_en, name\_bn, category\_id, is\_credit\_based | unique(code) |
| subject\_categories, subject\_groups | name |  |
| curriculum\_subjects | curriculum\_version\_id, subject\_id, education\_level\_id, is\_compulsory, credit\_hours nullable, full\_marks nullable | unique(curriculum\_version\_id, subject\_id, education\_level\_id) |
| subject\_combinations, subject\_combination\_items | group\_id, subject\_id | unique(combination\_id, subject\_id) |
| subject\_prerequisites | subject\_id, prerequisite\_subject\_id, min\_grade nullable | unique(subject\_id, prerequisite\_subject\_id) |
| assessment\_schemes | curriculum\_version\_id, name |  |
| assessment\_components | scheme\_id, name, type (written, mcq, practical, viva, assignment, project, ca), max\_marks, pass\_marks, weight |  |
| grading\_scales | name, curriculum\_version\_id |  |
| grading\_scale\_versions | grading\_scale\_id, version, effective\_from, effective\_to, approved\_by | unique(grading\_scale\_id, version) |
| grading\_scale\_rules | version\_id, min\_percent, max\_percent, letter, grade\_point, remark | no overlaps (validated in service) |
| promotion\_policies, graduation\_policies | program\_id, rules (relational child rows), effective\_from |  |

#### E. Students, guardians, admission, enrollment

| Table | Key columns | Constraints and indexes |
| --- | --- | --- |
| students | institution\_id, user\_id nullable, student\_no, status, admitted\_on | unique(institution\_id, student\_no) |
| student\_profiles | student\_id, name\_en, name\_bn, father\_name, mother\_name, dob, gender, birth\_reg\_no, nid\_no, blood\_group, nationality | unique(student\_id) |
| student\_identifiers | student\_id, type, value | unique(type, value) |
| student\_addresses | student\_id, type, division\_id, district\_id, upazila\_id, line |  |
| guardians | user\_id nullable, name, phone, email, occupation, nid\_no | index(phone) (not unique) |
| student\_guardians | student\_id, guardian\_id, relation, is\_primary, is\_emergency, can\_pay, verified\_at, verified\_by, ends\_on | unique active relationship via (student\_id, guardian\_id, ends\_on) |
| student\_documents | student\_id, type, file\_id, verified\_by |  |
| student\_previous\_education | student\_id, institution\_name, level, result, year |  |
| student\_medical\_records | student\_id, restricted fields | separate permission |
| student\_status\_histories | student\_id, from\_status, to\_status, reason, actor\_id, changed\_at | index(student\_id, changed\_at) |
| student\_transfers | student\_id, from\_enrollment\_id, to\_campus\_id, to\_program\_id, status, requested\_by, approved\_by |  |
| admission\_sessions | academic\_year\_id, campus\_id, name, opens\_on, closes\_on, status |  |
| admission\_circulars | session\_id, program\_id, class\_id nullable, seats, fee\_poisha, rules\_text |  |
| admission\_applications | session\_id, circular\_id, reference (ULID, unguessable), applicant\_name, applicant\_dob, guardian\_phone, status, student\_id nullable, duplicate\_flag | unique(reference), index(status) |
| admission\_documents, admission\_reviews | application\_id, reviewer\_id, decision, note |  |
| admission\_test\_schedules, admission\_test\_results | application\_id, marks, result | unique(schedule\_id, application\_id) |
| admission\_interviews | application\_id, panel, score |  |
| admission\_merit\_lists, admission\_merit\_list\_items | list\_id, application\_id, rank, quota\_type | unique(list\_id, application\_id) |
| admission\_offers, admission\_waitlists | application\_id, status, expires\_at |  |
| student\_enrollments | student\_id, campus\_id, academic\_year\_id, program\_id, class\_id, section\_id nullable, roll\_no, curriculum\_version\_id, status (active, promoted, retained, transferred, withdrawn, graduated), started\_on, ended\_on | unique active student + year + program (partial via generated column), unique(section\_id, roll\_no) |
| enrollment\_status\_histories | enrollment\_id, from, to, reason, actor\_id |  |
| enrollment\_promotions | from\_enrollment\_id, to\_enrollment\_id, policy\_id, approved\_by |  |
| enrollment\_subjects | enrollment\_id, subject\_id, is\_optional | unique(enrollment\_id, subject\_id) |
| course\_registrations | enrollment\_id, term\_id, subject\_id, status, advisor\_id, credits | unique(enrollment\_id, term\_id, subject\_id) |

#### F. Teaching, timetable, attendance

| Table | Key columns | Constraints and indexes |
| --- | --- | --- |
| employees | user\_id, campus\_id, employee\_no, department\_id, designation\_id, joined\_on, status | unique(employee\_no) |
| teacher\_assignments | employee\_id, campus\_id, academic\_year\_id, class\_id, section\_id nullable, subject\_id, role (subject\_teacher, class\_teacher) | unique(employee\_id, academic\_year\_id, section\_id, subject\_id) |
| class\_routines, routine\_periods | section\_id, subject\_id, employee\_id, room\_id, weekday, starts\_at, ends\_at | clash checks in service |
| lesson\_plans, teaching\_materials | assignment\_id, title, file\_id |  |
| homework, assignments, assignment\_submissions | assignment\_id, enrollment\_id, submitted\_at, marks | unique(assignment\_id, enrollment\_id) |
| attendance\_sessions | campus\_id, section\_id, subject\_id nullable, session\_date, period\_id nullable, taken\_by, status (open, submitted, locked) | unique(section\_id, subject\_id, period\_id, session\_date) |
| student\_attendance | session\_id, enrollment\_id, status, remark | unique(session\_id, enrollment\_id) |
| attendance\_corrections, attendance\_correction\_approvals | attendance\_id, old\_status, new\_status, reason, requested\_by, approved\_by |  |
| employee\_attendance | employee\_id, date, in\_at, out\_at, status | unique(employee\_id, date) |
| leave\_types, leave\_applications, leave\_approvals | applicant\_user\_id, leave\_type\_id, from, to, status |  |
| attendance\_devices, attendance\_import\_logs | device\_type, vendor, payload\_ref |  |

#### G. Examinations and results

| Table | Key columns | Constraints and indexes |
| --- | --- | --- |
| examination\_sessions | campus\_id, academic\_year\_id, term\_id, name, status |  |
| exam\_types | code, name | unique(code) |
| exams | session\_id, exam\_type\_id, program\_id, class\_id, grading\_scale\_version\_id, scheme\_id, status (draft, scheduled, marking, moderation, approved, published, withdrawn) |  |
| exam\_subjects | exam\_id, subject\_id, scheduled\_at, room\_id | unique(exam\_id, subject\_id) |
| exam\_assessment\_components | exam\_subject\_id, component\_id, max\_marks, pass\_marks | unique(exam\_subject\_id, component\_id) |
| exam\_candidates | exam\_id, enrollment\_id, admit\_card\_no | unique(exam\_id, enrollment\_id) |
| mark\_entries | candidate\_id, exam\_subject\_id, component\_id, marks nullable, mark\_status (entered, absent, exempt), entered\_by, version | unique(candidate\_id, exam\_subject\_id, component\_id) |
| mark\_submissions, mark\_moderations | exam\_subject\_id, submitted\_by, moderated\_by, delta, reason | grace marks need permission |
| student\_subject\_results | candidate\_id, exam\_subject\_id, total\_marks, letter, grade\_point, is\_pass, calc\_version |  |
| student\_exam\_results | candidate\_id, total\_marks, gpa, result\_status, rank, calc\_version | unique(candidate\_id, calc\_version) |
| semester\_results | enrollment\_id, term\_id, gpa, cgpa, credits\_earned, standing | unique(enrollment\_id, term\_id) |
| result\_publications | exam\_id, approved\_by, approved\_at, published\_at | required before any visibility |
| result\_corrections, result\_approval\_histories | result\_id, old\_value, new\_value, reason, approved\_by |  |
| transcript\_records | enrollment\_id, document\_no, issued\_at |  |

#### H. Finance and accounting

| Table | Key columns | Constraints and indexes |
| --- | --- | --- |
| fee\_categories, fee\_types | category\_id, name, is\_recurring |  |
| fee\_structures | campus\_id, academic\_year\_id, program\_id nullable, class\_id nullable, name, status |  |
| fee\_structure\_items | structure\_id, fee\_type\_id, amount\_poisha, frequency, due\_day |  |
| student\_fee\_assignments | enrollment\_id, structure\_id, effective\_from, effective\_to |  |
| student\_fee\_adjustments | enrollment\_id, fee\_type\_id, type (discount, waiver, surcharge), amount\_poisha, reason, approved\_by |  |
| invoices | campus\_id, invoice\_no, student\_id, enrollment\_id nullable, billing\_name\_snapshot, status (draft, issued, partial, paid, cancelled, void), issue\_date, due\_date, total\_poisha, paid\_poisha, balance\_poisha | unique(institution\_id, invoice\_no), index(student\_id, status) |
| invoice\_items | invoice\_id, fee\_type\_id, description, qty, unit\_poisha, discount\_poisha, total\_poisha |  |
| payments | campus\_id, receipt\_no, payer\_name, method\_id, provider, provider\_txn\_id, idempotency\_key, amount\_poisha, status (initiated, pending, verified, failed, reversed), received\_at, verified\_by | unique(provider, provider\_txn\_id), unique(idempotency\_key) |
| payment\_allocations | payment\_id, invoice\_id, amount\_poisha | unique(payment\_id, invoice\_id), sum checked in service |
| payment\_methods, payment\_gateways | key, config (encrypted) |  |
| payment\_events | payment\_id, event\_type, raw\_payload\_hash, signature\_ok, received\_at | unique(provider, event\_id) |
| refunds | payment\_id, amount\_poisha, status, requested\_by, approved\_by, reason |  |
| scholarships, scholarship\_applications, student\_scholarships, discount\_rules | criteria, percent\_bp or amount\_poisha |  |
| financial\_years, accounting\_periods | starts\_on, ends\_on, locked\_at |  |
| chart\_of\_accounts | code, name, type (asset, liability, equity, income, expense), parent\_id, is\_postable | unique(code) |
| journal\_entries | entry\_no, financial\_year\_id, posted\_on, source\_type, source\_id, status (draft, posted, reversed), reversal\_of\_id, total\_debit\_poisha, total\_credit\_poisha | CHECK debit = credit when posted |
| journal\_lines | entry\_id, account\_id, campus\_id, debit\_poisha, credit\_poisha, memo | exactly one of debit or credit is non-zero |
| cash\_accounts, bank\_accounts, bank\_transactions, bank\_reconciliations |  |  |
| expenses, income\_records, expense\_categories |  |  |
| financial\_approvals | subject\_type, subject\_id, approver\_id, decision |  |

#### I. HR and payroll

| Table | Key columns |
| --- | --- |
| designations, salary\_grades, salary\_structures, salary\_components | code, name, type (earning, deduction), calc\_method |
| employee\_contracts | employee\_id, type, starts\_on, ends\_on, salary\_structure\_id |
| employee\_salary\_assignments | employee\_id, structure\_id, base\_poisha, effective\_from |
| payroll\_periods, payroll\_runs | period\_id, campus\_id, status (draft, approved, paid, posted) |
| payroll\_items, payroll\_item\_components | run\_id, employee\_id, gross\_poisha, net\_poisha |
| salary\_payments | payroll\_item\_id, method, paid\_on, journal\_entry\_id |
| employee\_leave\_balances, employee\_documents, employee\_clearances |  |

#### J. Library, transport, hostel, inventory

| Module | Tables |
| --- | --- |
| Library | library\_branches, book\_categories, book\_authors, book\_publishers, books, book\_copies (accession\_no unique, barcode unique), library\_memberships, book\_issues, book\_returns, book\_reservations, library\_fines |
| Transport | vehicles, vehicle\_documents, vehicle\_maintenance, vehicle\_fuel\_logs, drivers, transport\_routes, transport\_stops, transport\_route\_stops, transport\_schedules, student\_transport\_allocations, transport\_attendance |
| Hostel | hostels, hostel\_buildings, hostel\_rooms, hostel\_beds (unique per room), hostel\_allocations, hostel\_visitors, hostel\_attendance, hostel\_complaints |
| Inventory | asset\_categories, assets, asset\_assignments, asset\_maintenance, suppliers, purchase\_requests, purchase\_orders, purchase\_order\_items, goods\_receipts, inventory\_items, inventory\_stocks, stock\_movements, stock\_issues, stock\_returns, stock\_adjustments |

Fee integration: transport and hostel allocations create `student_fee_adjustments` or invoice items through a service, never direct payment rows.

#### K. Communication, CMS, documents, system

| Module | Tables |
| --- | --- |
| Communication | notices, notice\_recipients, announcements, events, event\_registrations, message\_threads, messages, message\_participants, notification\_templates (locale, channel), notification\_logs, sms\_logs, email\_logs, push\_subscriptions, communication\_preferences |
| CMS | cms\_pages, cms\_menus, cms\_menu\_items, cms\_banners, cms\_galleries, cms\_gallery\_items, cms\_documents, seo\_metadata |
| Documents | document\_templates, issued\_documents (document\_no unique, type, subject\_type, subject\_id, issued\_by, issued\_at, revoked\_at, verification\_token) |
| Reference | geo\_divisions, geo\_districts, geo\_upazilas, geo\_unions, education\_boards, reference\_import\_batches (source, version, verified\_at) |
| System | audit\_logs, activity\_logs, security\_events, data\_access\_logs, file\_uploads, file\_access\_logs, system\_settings, system\_integrations, webhook\_endpoints, webhook\_events, import\_batches, export\_batches, scheduled\_reports, background\_job\_logs |

`audit_logs`: actor\_id, action, subject\_type, subject\_id, campus\_id, old\_values, new\_values, reason, request\_id, ip, created\_at. Append-only; no update or delete from the application.

### 2.3 Migration order

1. Core: institutions, campuses, users, profiles, roles, permissions, assignments, audit\_logs, settings, file\_uploads.
2. Academic foundation: academic\_years, terms, faculties, departments, education\_levels, curricula, versions, subjects, programs, classes, sections, grading and assessment tables.
3. People: employees, students, guardians, student\_guardians, admission tables, student\_enrollments, histories.
4. Teaching and attendance.
5. Examinations and results.
6. Finance and accounting.
7. HR and payroll.
8. Library, transport, hostel, inventory.
9. Communication, CMS, documents, reports.

Money and result tables are the highest-risk migrations; add constraint tests for each.

### 2.4 Critical constraints summary

| Rule | Enforcement |
| --- | --- |
| One attendance row per enrollment per session | unique(session\_id, enrollment\_id) |
| One mark per candidate, subject, component | unique index |
| Provider transaction never duplicated | unique(provider, provider\_txn\_id) plus idempotency key |
| Journal balanced | service check and DB CHECK on posted totals |
| Posted rows immutable | model guard, no update routes, DB trigger optional |
| Result needs approval to publish | FK result\_publications.approved\_by NOT NULL |
| No active duplicate guardian link | unique on (student\_id, guardian\_id, active flag) |
| Invoice balance never negative | CHECK(balance\_poisha >= 0) |
