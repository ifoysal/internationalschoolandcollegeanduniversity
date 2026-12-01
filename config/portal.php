<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Portal configuration
    |--------------------------------------------------------------------------
    |
    | Role keys are resolved against `roles.key`. A role may belong to a
    | portal; the portal determines the default dashboard, layout family
    | and navigation menu. Portals are additive — new roles map here.
    |
    */

    // Lower value = preferred default workspace when a user holds several roles.
    'role_priority' => [
        'super_admin' => 10,
        'institution_admin' => 20,
        'campus_admin' => 30,
        'principal' => 40,
        'vice_principal' => 41,
        'vice_chancellor' => 42,
        'director' => 43,
        'hod' => 44,
        'academic_admin' => 45,
        'registrar' => 46,
        'admission_manager' => 47,
        'admission_officer' => 48,
        'exam_controller' => 49,
        'exam_officer' => 50,
        'result_processor' => 51,
        'accounts_admin' => 52,
        'finance_controller' => 53,
        'accountant' => 54,
        'cashier' => 55,
        'hr_manager' => 56,
        'hr_officer' => 57,
        'payroll_officer' => 58,
        'teacher' => 60,
        'faculty' => 60,
        'staff' => 70,
        'librarian' => 71,
        'library_assistant' => 72,
        'transport_manager' => 73,
        'transport_officer' => 74,
        'driver' => 75,
        'hostel_manager' => 76,
        'warden' => 77,
        'receptionist' => 78,
        'inventory_manager' => 79,
        'storekeeper' => 80,
        'procurement_officer' => 81,
        'support_agent' => 82,
        'auditor' => 83,
        'student' => 90,
        'parent' => 91,
        'alumni' => 92,
        'board_member' => 5,
    ],

    // Role key → default dashboard route name. Unmapped roles fall back
    // to the generic `dashboard` route until their portal ships.
    // Academic/executive roles reuse the admin workspace until their
    // dedicated portals land (Phase 4/5); service/library/transport roles
    // stay on the generic dashboard until their modules exist.
    'role_dashboards' => [
        'super_admin' => 'admin.dashboard',
        'institution_admin' => 'admin.dashboard',
        'campus_admin' => 'admin.dashboard',
        'registrar' => 'admin.dashboard',
        'accounts_admin' => 'admin.dashboard',
        'principal' => 'admin.dashboard',
        'vice_principal' => 'admin.dashboard',
        'vice_chancellor' => 'admin.dashboard',
        'director' => 'admin.dashboard',
        'hod' => 'admin.dashboard',
        'academic_admin' => 'admin.dashboard',
        'admission_officer' => 'admin.dashboard',
        'admission_manager' => 'admin.dashboard',
        'exam_controller' => 'admin.dashboard',
        'exam_officer' => 'admin.dashboard',
        'result_processor' => 'admin.dashboard',
        'finance_controller' => 'admin.dashboard',
        'accountant' => 'admin.dashboard',
        'cashier' => 'admin.dashboard',
        'hr_manager' => 'admin.dashboard',
        'hr_officer' => 'admin.dashboard',
        'payroll_officer' => 'admin.dashboard',
        'librarian' => 'admin.dashboard',
        'library_assistant' => 'admin.dashboard',
        'transport_manager' => 'admin.dashboard',
        'transport_officer' => 'admin.dashboard',
        'hostel_manager' => 'admin.dashboard',
        'warden' => 'admin.dashboard',
        'teacher' => 'teacher.dashboard',
        'faculty' => 'teacher.dashboard',
        'student' => 'student.dashboard',
        'parent' => 'parent.dashboard',
        'staff' => 'staff.dashboard',
        'alumni' => 'self.dashboard',
    ],

    /*
    | Portals. `roles` lists role keys that may enter the portal.
    | `menu` is a list of groups; each item requires `route` (route name),
    | optional `permission` (any-of, comma separated) and `match` patterns
    | for the active state. Labels use `portal.nav.*` lang keys.
    */
    'portals' => [

        'admin' => [
            'label_key' => 'portal.portal.admin',
            'dashboard' => 'admin.dashboard',
            'roles' => [
                'super_admin', 'institution_admin', 'campus_admin', 'registrar',
                'accounts_admin', 'principal', 'vice_principal', 'vice_chancellor',
                'director', 'hod', 'academic_admin', 'admission_officer',
                'admission_manager', 'exam_controller', 'exam_officer', 'result_processor',
                'finance_controller', 'accountant', 'cashier', 'hr_manager', 'hr_officer', 'payroll_officer',
                'librarian', 'library_assistant', 'transport_manager', 'transport_officer',
                'hostel_manager', 'warden',
            ],
            'menu' => [
                ['key' => 'portal.nav.overview', 'items' => [
                    ['label' => 'portal.nav.dashboard', 'route' => 'admin.dashboard', 'icon' => 'speedometer2', 'match' => 'admin.dashboard'],
                ]],
                ['key' => 'portal.nav.organization', 'items' => [
                    ['label' => 'portal.nav.campuses', 'route' => 'admin.campuses.index', 'permission' => 'campus.view', 'icon' => 'building', 'match' => 'admin.campuses.*'],
                    ['label' => 'portal.nav.users', 'route' => 'admin.users.index', 'permission' => 'users.view', 'icon' => 'people', 'match' => 'admin.users.*'],
                ]],
                ['key' => 'portal.nav.people', 'items' => [
                    ['label' => 'portal.nav.employees', 'route' => 'admin.employees.index', 'permission' => 'employees.view', 'icon' => 'person-badge', 'match' => 'admin.employees.*'],
                    ['label' => 'portal.nav.designations', 'route' => 'admin.designations.index', 'permission' => 'employees.view', 'icon' => 'award', 'match' => 'admin.designations.*'],
                    ['label' => 'portal.nav.teacher_assignments', 'route' => 'admin.teacher-assignments.index', 'permission' => 'teaching.view', 'icon' => 'person-workspace', 'match' => 'admin.teacher-assignments.*'],
                    ['label' => 'portal.nav.leave_types', 'route' => 'admin.leave-types.index', 'permission' => 'leave.view', 'icon' => 'calendar-minus', 'match' => 'admin.leave-types.*'],
                    ['label' => 'portal.nav.leave_applications', 'route' => 'admin.leave-applications.index', 'permission' => 'leave.view', 'icon' => 'calendar-x', 'match' => 'admin.leave-applications.*'],
                ]],
                ['key' => 'portal.nav.students', 'items' => [
                    ['label' => 'portal.nav.students', 'route' => 'admin.students.index', 'permission' => 'students.view', 'icon' => 'mortarboard', 'match' => 'admin.students.*'],
                    ['label' => 'portal.nav.enrollments', 'route' => 'admin.enrollments.index', 'permission' => 'students.view', 'icon' => 'card-checklist', 'match' => 'admin.enrollments.*'],
                    ['label' => 'portal.nav.course_registrations', 'route' => 'admin.course-registrations.index', 'permission' => 'enrollments.view', 'icon' => 'journal-check', 'match' => 'admin.course-registrations.*'],
                    ['label' => 'portal.nav.promotions', 'route' => 'admin.promotions.index', 'permission' => 'enrollments.view', 'icon' => 'arrow-up-circle', 'match' => 'admin.promotions.*'],
                    ['label' => 'portal.nav.admissions', 'route' => 'admin.admission-sessions.index', 'permission' => 'admissions.view', 'icon' => 'clipboard-check', 'match' => 'admin.admission-sessions.*', 'children' => [
                        ['label' => 'portal.nav.applications', 'route' => 'admin.admission-applications.index', 'permission' => 'admissions.view', 'match' => 'admin.admission-applications.*'],
                    ]],
                ]],
                ['key' => 'portal.nav.academic', 'items' => [
                    ['label' => 'portal.nav.academic_years', 'route' => 'admin.academic-years.index', 'permission' => 'academic_years.view', 'icon' => 'calendar3', 'match' => 'admin.academic-years.*'],
                    ['label' => 'portal.nav.faculties', 'route' => 'admin.faculties.index', 'permission' => 'faculties.view', 'icon' => 'diagram-3', 'match' => 'admin.faculties.*'],
                    ['label' => 'portal.nav.departments', 'route' => 'admin.departments.index', 'permission' => 'departments.view', 'icon' => 'buildings', 'match' => 'admin.departments.*'],
                    ['label' => 'portal.nav.programs', 'route' => 'admin.programs.index', 'permission' => 'programs.view', 'icon' => 'journal-bookmark', 'match' => 'admin.programs.*'],
                    ['label' => 'portal.nav.classes', 'route' => 'admin.classes.index', 'permission' => 'classes.view', 'icon' => 'easel', 'match' => 'admin.classes.*', 'children' => [
                        ['label' => 'portal.nav.sections', 'route' => 'admin.sections.index', 'permission' => 'classes.view', 'match' => 'admin.sections.*'],
                        ['label' => 'portal.nav.shifts', 'route' => 'admin.shifts.index', 'permission' => 'classes.view', 'match' => 'admin.shifts.*'],
                    ]],
                    ['label' => 'portal.nav.subjects', 'route' => 'admin.subjects.index', 'permission' => 'subjects.view', 'icon' => 'book', 'match' => 'admin.subjects.*', 'children' => [
                        ['label' => 'portal.nav.subject_taxonomy', 'route' => 'admin.subject-taxonomy.index', 'permission' => 'subjects.view', 'match' => 'admin.subject-taxonomy.*'],
                        ['label' => 'portal.nav.subject_combinations', 'route' => 'admin.subject-combinations.index', 'permission' => 'subjects.view', 'match' => 'admin.subject-combinations.*'],
                    ]],
                    ['label' => 'portal.nav.curricula', 'route' => 'admin.curricula.index', 'permission' => 'curricula.view', 'icon' => 'backpack', 'match' => 'admin.curricula.*', 'children' => [
                        ['label' => 'portal.nav.grading_scales', 'route' => 'admin.grading-scales.index', 'permission' => 'curricula.view', 'match' => 'admin.grading-scales.*'],
                        ['label' => 'portal.nav.assessment_schemes', 'route' => 'admin.assessment-schemes.index', 'permission' => 'curricula.view', 'match' => 'admin.assessment-schemes.*'],
                    ]],
                    ['label' => 'portal.nav.policies', 'route' => 'admin.policies.index', 'permission' => 'programs.view', 'icon' => 'file-earmark-text', 'match' => 'admin.policies.*'],
                    ['label' => 'portal.nav.calendar', 'route' => 'admin.calendar.index', 'permission' => 'academic_years.view', 'icon' => 'calendar-event', 'match' => 'admin.calendar.*'],
                    ['label' => 'portal.nav.homework', 'route' => 'admin.homework.index', 'permission' => 'teaching.view', 'icon' => 'journal-text', 'match' => 'admin.homework.*'],
                    ['label' => 'portal.nav.assignments', 'route' => 'admin.assignments.index', 'permission' => 'teaching.view', 'icon' => 'clipboard-data', 'match' => 'admin.assignments.*'],
                ]],
                ['key' => 'portal.nav.operations', 'items' => [
                    ['label' => 'portal.nav.routines', 'route' => 'admin.routines.index', 'permission' => 'teaching.view', 'icon' => 'calendar-week', 'match' => 'admin.routines.*'],
                    ['label' => 'portal.nav.attendance', 'route' => 'admin.attendance.index', 'permission' => 'attendance.view', 'icon' => 'check2-square', 'match' => 'admin.attendance.*', 'children' => [
                        ['label' => 'portal.nav.attendance_corrections', 'route' => 'admin.attendance-corrections.index', 'permission' => 'attendance.view', 'match' => 'admin.attendance-corrections.*'],
                        ['label' => 'portal.nav.employee_attendance', 'route' => 'admin.employee-attendance.index', 'permission' => 'attendance.manage', 'match' => 'admin.employee-attendance.*'],
                        ['label' => 'portal.nav.attendance_devices', 'route' => 'admin.attendance-devices.index', 'permission' => 'attendance.manage', 'match' => 'admin.attendance-devices.*'],
                    ]],
                    ['label' => 'portal.nav.exam_sessions', 'route' => 'admin.exam-sessions.index', 'permission' => 'exams.view', 'icon' => 'journal-check', 'match' => ['admin.exam-sessions.*', 'admin.exams.*', 'admin.marks.*', 'admin.results.*'], 'children' => [
                        ['label' => 'portal.nav.semester_results', 'route' => 'admin.semester-results.terms', 'permission' => 'results.view', 'match' => ['admin.semester-results.*']],
                        ['label' => 'portal.nav.transcripts', 'route' => 'admin.transcripts.index', 'permission' => 'results.view', 'match' => 'admin.transcripts.*'],
                    ]],
                ]],
                ['key' => 'portal.nav.library', 'items' => [
                    ['label' => 'portal.nav.books', 'route' => 'admin.books.index', 'permission' => 'library.view', 'icon' => 'book', 'match' => 'admin.books.*'],
                    ['label' => 'portal.nav.library_members', 'route' => 'admin.library-members.index', 'permission' => 'library.view', 'icon' => 'person-vcard', 'match' => 'admin.library-members.*'],
                    ['label' => 'portal.nav.book_issues', 'route' => 'admin.book-issues.index', 'permission' => 'library.view', 'icon' => 'box-arrow-right', 'match' => 'admin.book-issues.*'],
                    ['label' => 'portal.nav.book_reservations', 'route' => 'admin.book-reservations.index', 'permission' => 'library.view', 'icon' => 'bookmark-star', 'match' => 'admin.book-reservations.*'],
                    ['label' => 'portal.nav.library_fines', 'route' => 'admin.library-fines.index', 'permission' => 'library.fines.manage', 'icon' => 'cash', 'match' => 'admin.library-fines.*'],
                    ['label' => 'portal.nav.library_masters', 'route' => 'admin.library-masters.index', 'permission' => 'library.manage', 'icon' => 'diagram-2', 'match' => 'admin.library-masters.*'],
                ]],
                ['key' => 'portal.nav.transport', 'items' => [
                    ['label' => 'portal.nav.vehicles', 'route' => 'admin.vehicles.index', 'permission' => 'transport.view', 'icon' => 'bus-front', 'match' => 'admin.vehicles.*'],
                    ['label' => 'portal.nav.drivers', 'route' => 'admin.drivers.index', 'permission' => 'transport.view', 'icon' => 'person-badge', 'match' => 'admin.drivers.*'],
                    ['label' => 'portal.nav.transport_routes', 'route' => 'admin.transport-routes.index', 'permission' => 'transport.view', 'icon' => 'signpost-split', 'match' => 'admin.transport-routes.*'],
                    ['label' => 'portal.nav.transport_allocations', 'route' => 'admin.transport-allocations.index', 'permission' => 'transport.view', 'icon' => 'person-plus', 'match' => 'admin.transport-allocations.*'],
                ]],
                ['key' => 'portal.nav.hostel', 'items' => [
                    ['label' => 'portal.nav.hostels', 'route' => 'admin.hostels.index', 'permission' => 'hostel.view', 'icon' => 'house-door', 'match' => 'admin.hostels.*'],
                    ['label' => 'portal.nav.hostel_allocations', 'route' => 'admin.hostel-allocations.index', 'permission' => 'hostel.view', 'icon' => 'person-plus', 'match' => 'admin.hostel-allocations.*'],
                    ['label' => 'portal.nav.hostel_attendance', 'route' => 'admin.hostel-ops.attendance', 'permission' => 'hostel.view', 'icon' => 'calendar-check', 'match' => 'admin.hostel-ops.attendance*'],
                    ['label' => 'portal.nav.hostel_visitors', 'route' => 'admin.hostel-ops.visitors', 'permission' => 'hostel.view', 'icon' => 'person-bounding-box', 'match' => 'admin.hostel-ops.visitors*'],
                    ['label' => 'portal.nav.hostel_complaints', 'route' => 'admin.hostel-ops.complaints', 'permission' => 'hostel.view', 'icon' => 'chat-square-text', 'match' => 'admin.hostel-ops.complaints*'],
                ]],
                ['key' => 'portal.nav.inventory', 'items' => [
                    ['label' => 'portal.nav.inventory_items', 'route' => 'admin.inventory-items.index', 'permission' => 'inventory.view', 'icon' => 'box-seam', 'match' => 'admin.inventory-items.*'],
                    ['label' => 'portal.nav.assets', 'route' => 'admin.assets.index', 'permission' => 'inventory.view', 'icon' => 'pc-display', 'match' => 'admin.assets.*'],
                    ['label' => 'portal.nav.suppliers', 'route' => 'admin.suppliers.index', 'permission' => 'inventory.view', 'icon' => 'truck', 'match' => 'admin.suppliers.*'],
                    ['label' => 'portal.nav.purchase_orders', 'route' => 'admin.purchase-orders.index', 'permission' => 'inventory.view', 'icon' => 'cart-check', 'match' => 'admin.purchase-orders.*', 'children' => [
                        ['label' => 'portal.nav.purchase_requests', 'route' => 'admin.purchase-requests.index', 'permission' => 'inventory.view', 'match' => 'admin.purchase-requests.*'],
                        ['label' => 'portal.nav.goods_receipts', 'route' => 'admin.goods-receipts.index', 'permission' => 'inventory.view', 'match' => 'admin.goods-receipts.*'],
                    ]],
                ]],
                ['key' => 'portal.nav.finance', 'items' => [
                    ['label' => 'portal.nav.fee_types', 'route' => 'admin.fee-types.index', 'permission' => 'fees.view', 'icon' => 'tags', 'match' => 'admin.fee-types.*'],
                    ['label' => 'portal.nav.fee_structures', 'route' => 'admin.fee-structures.index', 'permission' => 'fees.view', 'icon' => 'diagram-2', 'match' => 'admin.fee-structures.*'],
                    ['label' => 'portal.nav.fee_assignments', 'route' => 'admin.fee-assignments.index', 'permission' => 'fees.view', 'icon' => 'person-check', 'match' => 'admin.fee-assignments.*'],
                    ['label' => 'portal.nav.scholarships', 'route' => 'admin.scholarships.index', 'permission' => 'fees.view', 'icon' => 'mortarboard', 'match' => 'admin.scholarships.*'],
                    ['label' => 'portal.nav.invoices', 'route' => 'admin.invoices.index', 'permission' => 'invoices.view', 'icon' => 'receipt', 'match' => 'admin.invoices.*'],
                    ['label' => 'portal.nav.payments', 'route' => 'admin.payments.index', 'permission' => 'payments.view', 'icon' => 'cash-coin', 'match' => 'admin.payments.*|admin.refunds.*', 'children' => [
                        ['label' => 'portal.nav.refunds', 'route' => 'admin.refunds.index', 'permission' => 'payments.view', 'match' => 'admin.refunds.*'],
                    ]],
                    ['label' => 'portal.nav.journals', 'route' => 'admin.journals.index', 'permission' => 'accounts.view', 'icon' => 'journal-text', 'match' => 'admin.journals.*', 'children' => [
                        ['label' => 'portal.nav.trial_balance', 'route' => 'admin.reports.trial-balance', 'permission' => 'accounts.view', 'match' => 'admin.reports.trial-balance'],
                        ['label' => 'portal.nav.ledger', 'route' => 'admin.reports.ledger', 'permission' => 'accounts.view', 'match' => 'admin.reports.ledger'],
                        ['label' => 'portal.nav.cashbook', 'route' => 'admin.reports.cashbook', 'permission' => 'accounts.view', 'match' => 'admin.reports.cashbook'],
                        ['label' => 'portal.nav.registers', 'route' => 'admin.registers.index', 'permission' => 'accounts.view', 'match' => 'admin.registers.*'],
                    ]],
                    ['label' => 'portal.nav.payroll', 'route' => 'admin.payroll.index', 'permission' => 'payroll.view', 'icon' => 'wallet2', 'match' => 'admin.payroll.*|admin.salary-structures.*', 'children' => [
                        ['label' => 'portal.nav.salary_structures', 'route' => 'admin.salary-structures.index', 'permission' => 'payroll.view', 'match' => 'admin.salary-structures.*'],
                    ]],
                    ['label' => 'portal.nav.accounts', 'route' => 'admin.accounts.index', 'permission' => 'accounts.view', 'icon' => 'journal-bookmark', 'match' => 'admin.accounts.*'],
                    ['label' => 'portal.nav.expenses', 'route' => 'admin.expenses.index', 'permission' => 'accounts.view', 'icon' => 'cart-dash', 'match' => 'admin.expenses.*'],
                    ['label' => 'portal.nav.income', 'route' => 'admin.income.index', 'permission' => 'accounts.view', 'icon' => 'graph-up-arrow', 'match' => 'admin.income.*'],
                ]],
                ['key' => 'portal.nav.reports', 'items' => [
                    ['label' => 'portal.nav.analytics', 'route' => 'admin.analytics.index', 'permission' => 'reports.view', 'icon' => 'graph-up', 'match' => 'admin.analytics.*'],
                    ['label' => 'portal.nav.reports_catalog', 'route' => 'admin.reports.index', 'permission' => 'reports.view', 'icon' => 'bar-chart', 'match' => 'admin.reports.*'],
                ]],
                ['key' => 'portal.nav.website', 'items' => [
                    ['label' => 'portal.nav.announcements', 'route' => 'admin.announcements.index', 'permission' => 'announcements.view', 'icon' => 'megaphone', 'match' => 'admin.announcements.*'],
                    ['label' => 'portal.nav.messages', 'route' => 'admin.messages.index', 'permission' => 'messages.view', 'icon' => 'envelope', 'match' => 'admin.messages.*'],
                    ['label' => 'portal.nav.cms', 'route' => 'admin.cms-pages.index', 'permission' => 'website.pages.view,website.manage,website.menus.manage,website.media.manage', 'icon' => 'window-stack', 'match' => ['admin.cms-pages.*', 'admin.homepage-sections.*', 'admin.menus.*', 'admin.media.*'], 'children' => [
                        ['label' => 'portal.nav.cms_pages', 'route' => 'admin.cms-pages.index', 'permission' => 'website.pages.view', 'match' => 'admin.cms-pages.*'],
                        ['label' => 'portal.nav.homepage_sections', 'route' => 'admin.homepage-sections.index', 'permission' => 'website.manage', 'match' => 'admin.homepage-sections.*'],
                        ['label' => 'portal.nav.menus', 'route' => 'admin.menus.index', 'permission' => 'website.menus.manage', 'match' => 'admin.menus.*'],
                        ['label' => 'portal.nav.media', 'route' => 'admin.media.index', 'permission' => 'website.media.manage', 'match' => 'admin.media.*'],
                    ]],
                    ['label' => 'portal.nav.engagement', 'route' => 'admin.events.index', 'permission' => 'website.events.manage,website.manage,website.visits.manage', 'icon' => 'stars', 'match' => ['admin.events.*', 'admin.faqs.*', 'admin.documents.*', 'admin.testimonials.*', 'admin.leadership.*', 'admin.banners.*', 'admin.galleries.*', 'admin.visit-requests.*'], 'children' => [
                        ['label' => 'portal.nav.events', 'route' => 'admin.events.index', 'permission' => 'website.events.manage', 'match' => 'admin.events.*'],
                        ['label' => 'portal.nav.faqs', 'route' => 'admin.faqs.index', 'permission' => 'website.manage', 'match' => 'admin.faqs.*'],
                        ['label' => 'portal.nav.documents', 'route' => 'admin.documents.index', 'permission' => 'website.manage', 'match' => 'admin.documents.*'],
                        ['label' => 'portal.nav.testimonials', 'route' => 'admin.testimonials.index', 'permission' => 'website.manage', 'match' => 'admin.testimonials.*'],
                        ['label' => 'portal.nav.leadership', 'route' => 'admin.leadership.index', 'permission' => 'website.manage', 'match' => 'admin.leadership.*'],
                        ['label' => 'portal.nav.banners', 'route' => 'admin.banners.index', 'permission' => 'website.manage', 'match' => 'admin.banners.*'],
                        ['label' => 'portal.nav.galleries', 'route' => 'admin.galleries.index', 'permission' => 'website.manage', 'match' => 'admin.galleries.*'],
                        ['label' => 'portal.nav.visit_requests', 'route' => 'admin.visit-requests.index', 'permission' => 'website.visits.manage', 'match' => 'admin.visit-requests.*'],
                    ]],
                    ['label' => 'portal.nav.inquiries', 'route' => 'admin.inquiries.index', 'permission' => 'website.inquiries.view', 'icon' => 'chat-left-text', 'match' => 'admin.inquiries.*'],
                ]],
                ['key' => 'portal.nav.communication', 'items' => [
                    ['label' => 'portal.nav.internal_messages', 'route' => 'admin.inbox.index', 'permission' => 'messaging.view', 'icon' => 'chat-dots', 'match' => 'admin.inbox.*'],
                    ['label' => 'portal.nav.internal_events', 'route' => 'admin.internal-events.index', 'permission' => 'events.view', 'icon' => 'calendar2-event', 'match' => 'admin.internal-events.*'],
                    ['label' => 'portal.nav.issued_documents', 'route' => 'admin.issued-documents.index', 'permission' => 'documents.view', 'icon' => 'file-earmark-medical', 'match' => 'admin.issued-documents.*'],
                    ['label' => 'portal.nav.notices', 'route' => 'admin.notices.index', 'permission' => 'notices.view', 'icon' => 'megaphone', 'match' => 'admin.notices.*'],
                    ['label' => 'portal.nav.notifications', 'route' => 'admin.notifications.index', 'permission' => 'notifications.view', 'icon' => 'bell', 'match' => 'admin.notifications.*'],
                ]],
                ['key' => 'portal.nav.system', 'items' => [
                    ['label' => 'portal.nav.system_info', 'route' => 'admin.system.info', 'permission' => 'institution.manage', 'icon' => 'info-circle', 'match' => 'admin.system.*'],
                    ['label' => 'portal.nav.settings', 'route' => 'admin.settings.index', 'permission' => 'institution.manage', 'icon' => 'gear', 'match' => 'admin.settings.*'],
                    ['label' => 'portal.nav.webhooks', 'route' => 'admin.webhooks.index', 'permission' => 'integrations.manage', 'icon' => 'broadcast', 'match' => 'admin.webhooks.*'],
                    ['label' => 'portal.nav.payment_gateways', 'route' => 'admin.payment-gateways.index', 'permission' => 'integrations.manage', 'icon' => 'credit-card', 'match' => 'admin.payment-gateways.*|admin.payment-transactions.*'],
                    ['label' => 'portal.nav.sms', 'route' => 'admin.sms.index', 'permission' => 'integrations.manage', 'icon' => 'chat-dots', 'match' => 'admin.sms.*'],
                    ['label' => 'portal.nav.audit_logs', 'route' => 'admin.audit-logs.index', 'permission' => 'audit.view', 'icon' => 'journal-text', 'match' => 'admin.audit-logs.*'],
                    ['label' => 'portal.nav.system_jobs', 'route' => 'admin.system-jobs.index', 'permission' => 'audit.view', 'icon' => 'gear-wide-connected', 'match' => 'admin.system-jobs.*'],
                    ['label' => 'portal.nav.integrations', 'route' => 'admin.integrations.index', 'permission' => 'integrations.manage', 'icon' => 'plug', 'match' => 'admin.integrations.*'],
                    ['label' => 'portal.nav.search', 'route' => 'admin.search.index', 'permission' => 'students.view,users.view,invoices.view,campus.view', 'icon' => 'search', 'match' => 'admin.search.*'],
                ]],
            ],
        ],

        'self' => [
            'label_key' => 'portal.portal.self',
            'dashboard' => 'self.dashboard',
            'roles' => ['alumni'],
            'menu' => [
                ['key' => 'portal.nav.overview', 'items' => [
                    ['label' => 'portal.nav.dashboard', 'route' => 'self.dashboard', 'icon' => 'speedometer2', 'match' => 'self.dashboard'],
                ]],
            ],
        ],

        'student' => [
            'label_key' => 'portal.portal.student',
            'dashboard' => 'student.dashboard',
            'roles' => ['student'],
            'menu' => [
                ['key' => 'portal.nav.overview', 'items' => [
                    ['label' => 'portal.nav.dashboard', 'route' => 'student.dashboard', 'icon' => 'speedometer2', 'match' => 'student.*'],
                ]],
                ['key' => 'portal.nav.communication', 'items' => [
                    ['label' => 'portal.nav.notices', 'route' => 'student.notices.index', 'icon' => 'megaphone', 'match' => 'student.notices.*'],
                ]],
            ],
        ],

        'teacher' => [
            'label_key' => 'portal.portal.teacher',
            'dashboard' => 'teacher.dashboard',
            'roles' => ['teacher', 'faculty'],
            'menu' => [
                ['key' => 'portal.nav.overview', 'items' => [
                    ['label' => 'portal.nav.dashboard', 'route' => 'teacher.dashboard', 'icon' => 'speedometer2', 'match' => 'teacher.*'],
                ]],
                ['key' => 'portal.nav.communication', 'items' => [
                    ['label' => 'portal.nav.notices', 'route' => 'teacher.notices.index', 'icon' => 'megaphone', 'match' => 'teacher.notices.*'],
                ]],
                ['key' => 'portal.nav.teaching', 'items' => [
                    ['label' => 'portal.nav.my_classes', 'route' => 'teacher.classes.index', 'icon' => 'easel', 'match' => 'teacher.classes.*'],
                    ['label' => 'portal.nav.attendance_marking', 'route' => 'teacher.attendance.index', 'icon' => 'calendar-check', 'match' => 'teacher.attendance.*'],
                ]],
            ],
        ],

        'staff' => [
            'label_key' => 'portal.portal.staff',
            'dashboard' => 'staff.dashboard',
            'roles' => ['staff'],
            'menu' => [
                ['key' => 'portal.nav.overview', 'items' => [
                    ['label' => 'portal.nav.dashboard', 'route' => 'staff.dashboard', 'icon' => 'speedometer2', 'match' => 'staff.*'],
                ]],
                ['key' => 'portal.nav.communication', 'items' => [
                    ['label' => 'portal.nav.notices', 'route' => 'staff.notices.index', 'icon' => 'megaphone', 'match' => 'staff.notices.*'],
                ]],
            ],
        ],

        'parent' => [
            'label_key' => 'portal.portal.parent',
            'dashboard' => 'parent.dashboard',
            'roles' => ['parent'],
            'menu' => [
                ['key' => 'portal.nav.overview', 'items' => [
                    ['label' => 'portal.nav.dashboard', 'route' => 'parent.dashboard', 'icon' => 'speedometer2', 'match' => 'parent.dashboard'],
                ]],
                ['key' => 'portal.nav.children', 'items' => [
                    ['label' => 'portal.nav.my_children', 'route' => 'parent.children.index', 'icon' => 'people', 'match' => 'parent.children.*'],
                    ['label' => 'portal.nav.fees_payments', 'route' => 'parent.fees.index', 'icon' => 'cash-coin', 'match' => 'parent.fees.*'],
                ]],
                ['key' => 'portal.nav.communication', 'items' => [
                    ['label' => 'portal.nav.notices', 'route' => 'parent.notices.index', 'icon' => 'megaphone', 'match' => 'parent.notices.*'],
                ]],
            ],
        ],

    ],
];
