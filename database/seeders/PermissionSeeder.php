<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Phase 1 permission catalog. Module permissions are appended by
     * later phases; keys follow `module.resource.action`.
     */
    private const PERMISSIONS = [
        // Institution & campus
        ['institution.view', 'institution', 'View institution profile'],
        ['institution.update', 'institution', 'Update institution profile'],
        ['institution.manage', 'institution', 'Manage institution settings'],
        ['campus.view', 'campus', 'View campuses'],
        ['campus.create', 'campus', 'Create campuses'],
        ['campus.update', 'campus', 'Update campuses'],
        ['campus.manage', 'campus', 'Manage campus assignments'],
        ['building.view', 'building', 'View buildings and rooms'],
        ['building.manage', 'building', 'Manage buildings and rooms'],
        // Identity & access
        ['users.view', 'users', 'View users'],
        ['users.create', 'users', 'Create users'],
        ['users.update', 'users', 'Update users'],
        ['users.suspend', 'users', 'Suspend or activate users'],
        ['users.manage', 'users', 'Manage user roles and sessions'],
        ['roles.view', 'roles', 'View roles and permissions'],
        ['roles.manage', 'roles', 'Manage roles and permissions'],
        ['audit.view', 'audit', 'View audit logs'],
        ['audit.export', 'audit', 'Export audit logs'],
        ['files.view', 'files', 'View file registry'],
        ['files.upload', 'files', 'Upload files'],
        ['files.delete', 'files', 'Delete files'],
        // Academic structure & curriculum (Phase 3)
        ['academic_years.view', 'academic', 'View academic years and terms'],
        ['academic_years.manage', 'academic', 'Manage academic years, terms, calendar'],
        ['faculties.view', 'academic', 'View faculties'],
        ['faculties.manage', 'academic', 'Manage faculties'],
        ['departments.view', 'academic', 'View departments'],
        ['departments.manage', 'academic', 'Manage departments'],
        ['programs.view', 'academic', 'View programs'],
        ['programs.manage', 'academic', 'Manage programs'],
        ['classes.view', 'academic', 'View classes and sections'],
        ['classes.manage', 'academic', 'Manage classes and sections'],
        ['subjects.view', 'academic', 'View subjects'],
        ['subjects.manage', 'academic', 'Manage subjects and curriculum mapping'],
        ['curricula.view', 'academic', 'View curricula and grading scales'],
        ['curricula.manage', 'academic', 'Manage curricula, versions, grading scales'],
        ['academic.report', 'academic', 'View academic reports'],
        // Public website & CMS (Phase 2)
        ['announcements.view', 'website', 'View announcements'],
        ['announcements.manage', 'website', 'Manage announcements'],
        ['messages.view', 'website', 'View contact messages'],
        ['messages.manage', 'website', 'Manage contact messages'],
        // Public website CMS (Phase 3+)
        ['website.view', 'website', 'View website CMS'],
        ['website.manage', 'website', 'Manage website CMS'],
        ['website.settings.manage', 'website', 'Manage website settings'],
        ['website.pages.view', 'website', 'View CMS pages'],
        ['website.pages.create', 'website', 'Create CMS pages'],
        ['website.pages.update', 'website', 'Update CMS pages'],
        ['website.pages.publish', 'website', 'Publish or unpublish CMS content'],
        ['website.menus.manage', 'website', 'Manage website menus'],
        ['website.media.manage', 'website', 'Manage media library'],
        ['website.news.manage', 'website', 'Manage news articles'],
        ['website.events.manage', 'website', 'Manage events'],
        ['website.program_content.manage', 'website', 'Manage program content'],
        ['website.campus_content.manage', 'website', 'Manage campus content'],
        ['website.seo.manage', 'website', 'Manage SEO and redirects'],
        ['website.approvals.manage', 'website', 'Manage publication approvals'],
        ['website.inquiries.view', 'website', 'View admission inquiries'],
        ['website.inquiries.assign', 'website', 'Assign admission inquiries'],
        ['website.inquiries.update', 'website', 'Update admission inquiries'],
        ['website.visits.manage', 'website', 'Manage campus visit requests'],
        // Students, admissions & enrollment (Phase 4)
        ['students.view', 'students', 'View student records'],
        ['students.manage', 'students', 'Manage student records'],
        ['student_medical.view', 'students', 'View restricted medical records'],
        ['admissions.view', 'admissions', 'View admission sessions and applications'],
        ['admissions.manage', 'admissions', 'Manage admissions'],
        ['enrollments.view', 'enrollments', 'View enrollments'],
        ['enrollments.manage', 'enrollments', 'Manage enrollments and promotions'],
        // People & HR (Phase 5)
        ['employees.view', 'hr', 'View employee records'],
        ['employees.manage', 'hr', 'Manage employee records'],
        // Teaching, timetable & attendance (Phase 5)
        ['teaching.view', 'teaching', 'View teaching assignments, routines and materials'],
        ['teaching.manage', 'teaching', 'Manage teaching assignments, routines and materials'],
        ['attendance.view', 'attendance', 'View attendance records'],
        ['attendance.manage', 'attendance', 'Take and manage attendance sessions'],
        ['attendance.correct', 'attendance', 'Request attendance corrections'],
        ['attendance.approve', 'attendance', 'Approve attendance corrections'],
        ['leave.view', 'hr', 'View leave applications'],
        ['leave.apply', 'hr', 'Apply for leave'],
        ['leave.manage', 'hr', 'Manage leave types'],
        ['leave.approve', 'hr', 'Approve leave applications'],
        // Examinations & results (Phase 6)
        ['exams.view', 'exams', 'View examination sessions and exams'],
        ['exams.manage', 'exams', 'Manage examinations, schedules and candidates'],
        ['marks.enter', 'exams', 'Enter and submit marks'],
        ['marks.moderate', 'exams', 'Moderate submitted marks'],
        ['results.view', 'exams', 'View student results'],
        ['results.approve', 'exams', 'Approve and publish results'],
        ['results.correct', 'exams', 'Request result corrections'],
        // Finance & accounting (Phase 6)
        ['fees.view', 'finance', 'View fee structures and student fee assignments'],
        ['fees.manage', 'finance', 'Manage fee structures and adjustments'],
        ['invoices.view', 'finance', 'View invoices'],
        ['invoices.manage', 'finance', 'Create and manage invoices'],
        ['payments.view', 'finance', 'View payments and receipts'],
        ['payments.manage', 'finance', 'Record and verify payments'],
        ['payments.refund', 'finance', 'Approve refunds'],
        ['accounts.view', 'finance', 'View chart of accounts and journals'],
        ['accounts.manage', 'finance', 'Manage chart of accounts and journal entries'],
        ['payroll.view', 'hr', 'View payroll runs and payslips'],
        ['payroll.manage', 'hr', 'Run and manage payroll'],
        // Library (Phase 9)
        ['library.view', 'library', 'View library catalog and circulation'],
        ['library.manage', 'library', 'Manage library catalog, branches, members and masters'],
        ['library.circulate', 'library', 'Issue, return and reserve books'],
        ['library.fines.manage', 'library', 'Manage library fines'],
        // Transport (Phase 9)
        ['transport.view', 'transport', 'View transport vehicles, routes and allocations'],
        ['transport.manage', 'transport', 'Manage vehicles, drivers, routes and stops'],
        ['transport.assign', 'transport', 'Allocate students to transport routes'],
        // Hostel (Phase 9)
        ['hostel.view', 'hostel', 'View hostels, rooms, allocations and services'],
        ['hostel.manage', 'hostel', 'Manage hostels, buildings, rooms and beds'],
        ['hostel.allocate', 'hostel', 'Allocate students to hostel beds'],
        ['hostel.services', 'hostel', 'Manage hostel visitors, attendance and complaints'],
        // Communication & documents (Phase 10)
        ['notices.view', 'communication', 'View internal notices and messages'],
        ['notices.manage', 'communication', 'Create, publish and manage notices'],
        ['notifications.view', 'communication', 'View notification templates and logs'],
        ['notifications.manage', 'communication', 'Manage notification templates'],
        ['documents.view', 'documents', 'View issued documents'],
        ['documents.manage', 'documents', 'Issue, revoke and manage documents and templates'],
        // Reports & analytics (Phase 11)
        ['reports.view', 'reports', 'View and export institutional reports'],
        ['reports.schedule', 'reports', 'Manage scheduled reports'],
        ['messaging.view', 'communication', 'View internal message threads'],
        ['messaging.send', 'communication', 'Start threads and reply to internal messages'],
        ['events.view', 'communication', 'View internal events and registrations'],
        ['events.manage', 'communication', 'Create, publish and manage internal events and registrations'],
        ['integrations.manage', 'system', 'Manage webhook endpoints and system integrations'],
        // Inventory (Phase 9)
        ['inventory.view', 'inventory', 'View inventory items, stock, assets and purchases'],
        ['inventory.manage', 'inventory', 'Manage inventory items, stock movements, suppliers and assets'],
        ['inventory.purchase', 'inventory', 'Manage purchase requests, orders and goods receipts'],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as [$key, $module, $description]) {
            Permission::updateOrCreate(
                ['key' => $key],
                ['module' => $module, 'description' => $description],
            );
        }
    }
}
