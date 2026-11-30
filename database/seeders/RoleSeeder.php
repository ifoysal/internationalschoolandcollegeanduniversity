<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * System roles (institution_id = null). Institutions may clone or
     * extend these with custom roles. `all` grants the full Phase 1 catalog.
     */
    private const ROLES = [
        'super_admin' => [
            'name' => 'Super Administrator',
            'name_bn' => 'সুপার অ্যাডমিন',
            'permissions' => 'all',
        ],
        'institution_admin' => [
            'name' => 'Institution Administrator',
            'name_bn' => 'প্রতিষ্ঠান প্রশাসক',
            'permissions' => 'all',
        ],
        'campus_admin' => [
            'name' => 'Campus Administrator',
            'name_bn' => 'ক্যাম্পাস প্রশাসক',
            'permissions' => [
                'campus.view', 'campus.update', 'building.view', 'building.manage',
                'users.view', 'users.create', 'users.update',
                'audit.view', 'files.view', 'files.upload',
            ],
        ],
        'registrar' => [
            'name' => 'Registrar',
            'name_bn' => 'রেজিস্ট্রার',
            'permissions' => [
                'users.view', 'users.create', 'users.update',
                'campus.view', 'building.view', 'audit.view',
                'students.view', 'students.manage', 'student_medical.view',
                'admissions.view', 'admissions.manage',
                'enrollments.view', 'enrollments.manage',
                'employees.view',
                'exams.view', 'results.view',
                'files.view', 'files.upload',
            ],
        ],
        'accounts_admin' => [
            'name' => 'Accounts Administrator',
            'name_bn' => 'হিসাব প্রশাসক',
            'permissions' => [
                'campus.view', 'users.view', 'files.view', 'files.upload',
                'fees.view', 'fees.manage', 'invoices.view', 'invoices.manage',
                'payments.view', 'payments.manage',
            ],
        ],
        'teacher' => [
            'name' => 'Teacher',
            'name_bn' => 'শিক্ষক',
            'permissions' => [
                'campus.view', 'files.view', 'files.upload',
                'teaching.view', 'teaching.manage',
                'attendance.view', 'attendance.manage', 'attendance.correct',
                'leave.view', 'leave.apply',
            ],
        ],
        'exam_controller' => [
            'name' => 'Examination Controller',
            'name_bn' => 'পরীক্ষা নিয়ন্ত্রক',
            'permissions' => [
                'campus.view', 'users.view',
                'students.view', 'enrollments.view',
                'exams.view', 'exams.manage', 'marks.enter', 'marks.moderate',
                'results.view', 'results.approve', 'results.correct',
                'files.view', 'files.upload',
            ],
        ],
        'exam_officer' => [
            'name' => 'Examination Officer',
            'name_bn' => 'পরীক্ষা কর্মকর্তা',
            'permissions' => [
                'campus.view', 'students.view', 'enrollments.view',
                'exams.view', 'files.view', 'files.upload',
            ],
        ],
        'result_processor' => [
            'name' => 'Result Processor',
            'name_bn' => 'ফলাফল প্রক্রিয়াকরণকারী',
            'permissions' => [
                'campus.view', 'students.view',
                'exams.view', 'marks.enter', 'results.view',
                'files.view', 'files.upload',
            ],
        ],
        'principal' => [
            'name' => 'Principal',
            'name_bn' => 'প্রধান শিক্ষক',
            'permissions' => [
                'campus.view', 'building.view',
                'academic_years.view', 'faculties.view', 'departments.view',
                'programs.view', 'classes.view', 'subjects.view', 'curricula.view',
                'students.view', 'admissions.view', 'enrollments.view',
                'attendance.view', 'teaching.view', 'exams.view', 'results.view',
                'academic.report', 'files.view', 'files.upload',
            ],
        ],
        'vice_principal' => [
            'name' => 'Vice Principal',
            'name_bn' => 'উপরlegenheit প্রধান শিক্ষক',
            'permissions' => [
                'campus.view', 'building.view',
                'academic_years.view', 'faculties.view', 'departments.view',
                'programs.view', 'classes.view', 'subjects.view', 'curricula.view',
                'students.view', 'admissions.view', 'enrollments.view',
                'attendance.view', 'teaching.view', 'exams.view', 'results.view',
                'academic.report', 'files.view', 'files.upload',
            ],
        ],
        'vice_chancellor' => [
            'name' => 'Vice Chancellor',
            'name_bn' => 'উপাচার্য',
            'permissions' => [
                'institution.view', 'campus.view',
                'academic_years.view', 'faculties.view', 'departments.view',
                'programs.view', 'classes.view', 'subjects.view', 'curricula.view',
                'students.view', 'admissions.view', 'enrollments.view',
                'employees.view', 'attendance.view',
                'exams.view', 'results.view', 'results.approve',
                'announcements.view', 'academic.report', 'audit.view',
                'files.view', 'files.upload',
            ],
        ],
        'director' => [
            'name' => 'Director / Academic Director',
            'name_bn' => 'পরিচালক',
            'permissions' => [
                'campus.view', 'building.view',
                'academic_years.view', 'faculties.view', 'departments.view',
                'programs.view', 'classes.view', 'subjects.view', 'curricula.view',
                'students.view', 'admissions.view', 'enrollments.view',
                'employees.view', 'exams.view', 'results.view',
                'academic.report', 'files.view', 'files.upload',
            ],
        ],
        'hod' => [
            'name' => 'Head of Department',
            'name_bn' => 'বিভাগীয় প্রধান',
            'permissions' => [
                'campus.view', 'departments.view', 'faculties.view',
                'programs.view', 'classes.view', 'subjects.view', 'curricula.view',
                'students.view', 'enrollments.view',
                'employees.view', 'teaching.view', 'attendance.view',
                'exams.view', 'results.view', 'academic.report',
                'files.view', 'files.upload',
            ],
        ],
        'academic_admin' => [
            'name' => 'Academic Administrator',
            'name_bn' => 'একাডেমিক প্রশাসক',
            'permissions' => [
                'campus.view', 'building.view',
                'academic_years.manage', 'faculties.manage', 'departments.manage',
                'programs.manage', 'classes.manage', 'subjects.manage', 'curricula.manage',
                'enrollments.view', 'enrollments.manage',
                'academic.report', 'files.view', 'files.upload',
            ],
        ],
        'admission_officer' => [
            'name' => 'Admission Officer',
            'name_bn' => 'ভর্তি কর্মকর্তা',
            'permissions' => [
                'campus.view', 'admissions.view', 'admissions.manage',
                'students.view', 'files.view', 'files.upload',
            ],
        ],
        'admission_manager' => [
            'name' => 'Admission Manager',
            'name_bn' => 'ভর্তি ব্যবস্থাপক',
            'permissions' => [
                'campus.view', 'admissions.view', 'admissions.manage',
                'students.view', 'users.view', 'files.view', 'files.upload',
            ],
        ],
        'faculty' => [
            'name' => 'Faculty Member',
            'name_bn' => 'অনুষদ সদস্য',
            'permissions' => [
                'campus.view', 'files.view', 'files.upload',
                'teaching.view', 'teaching.manage',
                'attendance.view', 'attendance.manage', 'attendance.correct',
                'leave.view', 'leave.apply',
            ],
        ],
        'accounts_admin' => [
            'name' => 'Accounts Manager',
            'name_bn' => 'হিসাব ব্যবস্থাপক',
            'permissions' => [
                'campus.view', 'users.view', 'students.view', 'files.view', 'files.upload',
                'fees.view', 'fees.manage', 'invoices.view', 'invoices.manage',
                'payments.view', 'payments.manage', 'accounts.view',
            ],
        ],
        'accountant' => [
            'name' => 'Accountant',
            'name_bn' => 'হিসাবরক্ষক',
            'permissions' => [
                'campus.view', 'students.view', 'files.view', 'files.upload',
                'fees.view', 'invoices.view', 'invoices.manage',
                'payments.view', 'payments.manage', 'accounts.view',
            ],
        ],
        'cashier' => [
            'name' => 'Cashier',
            'name_bn' => 'ক্যাশিয়ার',
            'permissions' => [
                'campus.view', 'students.view', 'files.view',
                'fees.view', 'invoices.view', 'payments.view', 'payments.manage',
            ],
        ],
        'finance_controller' => [
            'name' => 'Finance Controller',
            'name_bn' => 'অর্থgyi নিয়ন্ত্রক',
            'permissions' => [
                'campus.view', 'audit.view', 'students.view', 'files.view', 'files.upload',
                'fees.view', 'fees.manage', 'invoices.view', 'invoices.manage',
                'payments.view', 'payments.manage', 'payments.refund',
                'accounts.view', 'accounts.manage',
            ],
        ],
        'hr_manager' => [
            'name' => 'HR Manager',
            'name_bn' => 'মানবসম্পদ ব্যবস্থাপক',
            'permissions' => [
                'campus.view', 'users.view', 'employees.view', 'employees.manage',
                'leave.view', 'leave.manage', 'leave.approve', 'attendance.view',
                'payroll.view', 'payroll.manage',
                'files.view', 'files.upload',
            ],
        ],
        'hr_officer' => [
            'name' => 'HR Officer',
            'name_bn' => 'মানবসম্পদ কর্মকর্তা',
            'permissions' => [
                'campus.view', 'employees.view', 'leave.view',
                'attendance.view', 'payroll.view', 'files.view', 'files.upload',
            ],
        ],
        'payroll_officer' => [
            'name' => 'Payroll Officer',
            'name_bn' => 'বেতন কর্মকর্তা',
            'permissions' => [
                'campus.view', 'employees.view', 'leave.view',
                'payroll.view', 'payroll.manage',
                'files.view', 'files.upload',
            ],
        ],
        'staff' => [
            'name' => 'Staff',
            'name_bn' => 'কর্মচারী',
            'permissions' => [
                'campus.view', 'leave.view', 'leave.apply',
                'attendance.view', 'files.view', 'files.upload',
            ],
        ],
        'librarian' => [
            'name' => 'Librarian',
            'name_bn' => 'গ্রন্থাগারিক',
            'permissions' => ['campus.view', 'files.view', 'files.upload', 'library.view', 'library.manage', 'library.circulate', 'library.fines.manage'],
        ],
        'library_assistant' => [
            'name' => 'Library Assistant',
            'name_bn' => 'গ্রন্থাগার সহকারী',
            'permissions' => ['campus.view', 'files.view', 'library.view', 'library.circulate'],
        ],
        'transport_manager' => [
            'name' => 'Transport Manager',
            'name_bn' => 'পরিবহন ব্যবস্থাপক',
            'permissions' => ['campus.view', 'students.view', 'files.view', 'files.upload', 'transport.view', 'transport.manage', 'transport.assign'],
        ],
        'transport_officer' => [
            'name' => 'Transport Officer',
            'name_bn' => 'পরিবহন কর্মকর্তা',
            'permissions' => ['campus.view', 'students.view', 'files.view', 'transport.view', 'transport.assign'],
        ],
        'driver' => [
            'name' => 'Driver',
            'name_bn' => 'চালক',
            'permissions' => ['files.view'],
        ],
        'hostel_manager' => [
            'name' => 'Hostel Manager',
            'name_bn' => 'হোস্টেল ব্যবস্থাপক',
            'permissions' => ['campus.view', 'students.view', 'files.view', 'files.upload', 'hostel.view', 'hostel.manage', 'hostel.allocate', 'hostel.services'],
        ],
        'warden' => [
            'name' => 'Hostel Warden',
            'name_bn' => 'হোস্টেল ওয়ার্ডেন',
            'permissions' => ['campus.view', 'students.view', 'files.view', 'hostel.view', 'hostel.services'],
        ],
        'receptionist' => [
            'name' => 'Receptionist',
            'name_bn' => 'রিসেপশনিস্ট',
            'permissions' => ['campus.view', 'files.view'],
        ],
        'inventory_manager' => [
            'name' => 'Inventory Manager',
            'name_bn' => 'মজুদ ব্যবস্থাপক',
            'permissions' => ['campus.view', 'files.view', 'files.upload'],
        ],
        'storekeeper' => [
            'name' => 'Storekeeper',
            'name_bn' => 'স্টোররক্ষক',
            'permissions' => ['campus.view', 'files.view'],
        ],
        'procurement_officer' => [
            'name' => 'Procurement Officer',
            'name_bn' => 'ক্রয় কর্মকর্তা',
            'permissions' => ['campus.view', 'files.view', 'files.upload'],
        ],
        'support_agent' => [
            'name' => 'Support Agent',
            'name_bn' => 'সহায়তা',
            'permissions' => ['campus.view', 'files.view'],
        ],
        'auditor' => [
            'name' => 'Auditor',
            'name_bn' => ' নিরীক্ষক',
            'permissions' => ['campus.view', 'audit.view', 'audit.export', 'academic.report', 'files.view'],
        ],
        'board_member' => [
            'name' => 'Board / Trustee',
            'name_bn' => 'বোর্ড/ট্রাস্টি',
            'permissions' => [
                'institution.view', 'campus.view',
                'academic.report', 'announcements.view', 'files.view',
            ],
        ],
        'external_examiner' => [
            'name' => 'External Examiner',
            'name_bn' => 'বহিঃশিক্ষক পরীক্ষক',
            'permissions' => ['exams.view', 'marks.enter', 'files.view', 'files.upload'],
        ],
        'alumni' => [
            'name' => 'Alumni',
            'name_bn' => 'প্রাক্তন শিক্ষার্থী',
            'permissions' => ['files.view'],
        ],
        'student' => [
            'name' => 'Student',
            'name_bn' => 'শিক্ষার্থী',
            'permissions' => ['files.upload'],
        ],
        'parent' => [
            'name' => 'Parent / Guardian',
            'name_bn' => 'অভিভাবক',
            'permissions' => [],
        ],
    ];

    public function run(): void
    {
        $allKeys = Permission::pluck('key')->all();

        foreach (self::ROLES as $key => $definition) {
            $role = Role::updateOrCreate(
                ['institution_id' => null, 'key' => $key],
                [
                    'name' => $definition['name'],
                    'name_bn' => $definition['name_bn'],
                    'is_system' => true,
                ],
            );

            $keys = $definition['permissions'] === 'all'
                ? $allKeys
                : $definition['permissions'];

            $permissionIds = Permission::whereIn('key', $keys)->pluck('id');
            $role->permissions()->sync($permissionIds);
        }
    }
}
