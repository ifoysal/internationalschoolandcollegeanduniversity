<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\AdmissionSession;
use App\Models\Announcement;
use App\Models\Book;
use App\Models\BookAuthor;
use App\Models\BookCategory;
use App\Models\BookCopy;
use App\Models\BookIssue;
use App\Models\BookPublisher;
use App\Models\Campus;
use App\Models\Curriculum;
use App\Models\CurriculumVersion;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Driver;
use App\Models\EducationLevel;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\ExamCandidate;
use App\Models\ExamSubject;
use App\Models\ExaminationSession;
use App\Models\Faculty;
use App\Models\FeeStructure;
use App\Models\FeeStructureItem;
use App\Models\FeeType;
use App\Models\Guardian;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelAttendance;
use App\Models\HostelBed;
use App\Models\HostelBuilding;
use App\Models\HostelComplaint;
use App\Models\HostelRoom;
use App\Models\HostelVisitor;
use App\Models\Institution;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LibraryBranch;
use App\Models\LibraryFine;
use App\Models\LibraryMembership;
use App\Models\Notice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PaymentMethod;
use App\Models\Program;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentEnrollment;
use App\Models\StudentExamResult;
use App\Models\StudentGuardian;
use App\Models\StudentSubjectResult;
use App\Models\Subject;
use App\Models\SubjectCategory;
use App\Models\TeacherAssignment;
use App\Models\TransportRoute;
use App\Models\TransportRouteStop;
use App\Models\TransportStop;
use App\Models\User;
use App\Models\UserCampusAssignment;
use App\Models\UserProfile;
use App\Models\UserRole;
use App\Models\Vehicle;
use App\Support\Money;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for development / UAT. Realistic Bangladeshi institutional
 * dataset: campuses, academics, students, staff, attendance, exams,
 * fees, library, transport, hostel, notices and announcements.
 *
 * Run: php artisan db:seed --class=DemoDataSeeder
 * All demo users share password "password".
 */
class DemoDataSeeder extends Seeder
{
    private Institution $institution;

    private array $campuses = [];

    private AcademicYear $year;

    private array $levels = [];

    private array $curriculumVersions = [];

    private array $subjects = [];

    private array $employees = [];

    private array $students = [];

    private array $enrollments = [];

    private int $seq = 0;

    public function run(): void
    {
        $this->institution = Institution::firstOrFail();

        $this->seedCampuses();
        $this->seedAcademicStructure();
        $this->seedPeople();
        $this->seedAcademicsOperations();
        $this->seedFinance();
        $this->seedCommunications();
        $this->seedLibrary();
        $this->seedTransport();
        $this->seedHostel();
        $this->seedExams();

        $this->command?->info('Demo data seeded.');
    }

    // ------------------------------------------------------------------

    private function seedCampuses(): void
    {
        $this->campuses = Campus::where('status', 'active')->get()->all();

        $extra = [
            ['code' => 'DHA', 'name_en' => 'Gulshan Campus', 'name_bn' => 'গুলশান ক্যাম্পাস', 'type' => 'main', 'address' => 'House 27, Road 119, Gulshan-1, Dhaka', 'phone' => '02-9880123'],
            ['code' => 'MOH', 'name_en' => 'Mohakhali Campus', 'name_bn' => 'মোহাখালী ক্যাম্পাস', 'type' => 'branch', 'address' => 'Plot 4, Shahid Syed Nazrul Islam Sarani, Mohakhali, Dhaka', 'phone' => '02-9880456'],
        ];
        foreach ($extra as $c) {
            $this->campuses[] = Campus::firstOrCreate(
                ['institution_id' => $this->institution->id, 'code' => $c['code']],
                $c + ['institution_id' => $this->institution->id, 'status' => 'active']
            );
        }
    }

    private function seedAcademicStructure(): void
    {
        $this->year = AcademicYear::firstOrCreate(
            ['institution_id' => $this->institution->id, 'name' => '2026'],
            ['starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'active']
        );

        $terms = [
            ['name' => 'First Term', 'kind' => 'term', 'starts_on' => '2026-01-05', 'ends_on' => '2026-04-30', 'sequence' => 1],
            ['name' => 'Second Term', 'kind' => 'term', 'starts_on' => '2026-05-10', 'ends_on' => '2026-09-15', 'sequence' => 2],
            ['name' => 'Annual', 'kind' => 'annual', 'starts_on' => '2026-01-05', 'ends_on' => '2026-12-15', 'sequence' => 3],
        ];
        foreach ($terms as $t) {
            AcademicTerm::firstOrCreate(
                ['academic_year_id' => $this->year->id, 'name' => $t['name']],
                $t + ['academic_year_id' => $this->year->id]
            );
        }

        $this->levels = EducationLevel::all()->keyBy('code')->all();

        foreach (Curriculum::all() as $curriculum) {
            $this->curriculumVersions[$curriculum->id] = CurriculumVersion::firstOrCreate(
                ['curriculum_id' => $curriculum->id, 'version' => '2026'],
                ['effective_from' => '2026-01-01', 'status' => 'active']
            );
        }

        $this->seedFacultiesAndDepartments();
        $this->seedProgramsClassesSubjects();
    }

    private function seedFacultiesAndDepartments(): void
    {
        $main = $this->campuses[0];

        $faculties = [
            ['code' => 'SCI', 'name_en' => 'Faculty of Science', 'name_bn' => 'বিজ্ঞান অনুষদ'],
            ['code' => 'HUM', 'name_en' => 'Faculty of Humanities', 'name_bn' => 'সাহিত্য অনুষদ'],
            ['code' => 'BUS', 'name_en' => 'Faculty of Business', 'name_bn' => 'ব্যবসা অনুষদ'],
        ];
        $facultyIds = [];
        foreach ($faculties as $f) {
            $facultyIds[$f['code']] = Faculty::firstOrCreate(
                ['campus_id' => $main->id, 'code' => $f['code']],
                $f + ['campus_id' => $main->id]
            )->id;
        }

        $departments = [
            ['faculty' => 'SCI', 'code' => 'PHY', 'name_en' => 'Physics', 'name_bn' => 'পদার্থবিজ্ঞান'],
            ['faculty' => 'SCI', 'code' => 'CHEM', 'name_en' => 'Chemistry', 'name_bn' => 'রসায়ন'],
            ['faculty' => 'SCI', 'code' => 'MATH', 'name_en' => 'Mathematics', 'name_bn' => 'গণিত'],
            ['faculty' => 'SCI', 'code' => 'BIO', 'name_en' => 'Biology', 'name_bn' => 'জীববিজ্ঞান'],
            ['faculty' => 'SCI', 'code' => 'CSE', 'name_en' => 'Computer Science & Engineering', 'name_bn' => 'কম্পিউটার বিজ্ঞান ও প্রকৌশল'],
            ['faculty' => 'HUM', 'code' => 'ENG', 'name_en' => 'English', 'name_bn' => 'ইংরেজি'],
            ['faculty' => 'HUM', 'code' => 'BAN', 'name_en' => 'Bangla', 'name_bn' => 'বাংলা'],
            ['faculty' => 'BUS', 'code' => 'ACC', 'name_en' => 'Accounting', 'name_bn' => 'হিসাববিজ্ঞান'],
            ['faculty' => 'BUS', 'code' => 'MKT', 'name_en' => 'Marketing', 'name_bn' => 'বিপণন'],
        ];
        foreach ($departments as $d) {
            Department::firstOrCreate(
                ['campus_id' => $main->id, 'code' => $d['code']],
                ['faculty_id' => $facultyIds[$d['faculty']], 'name_en' => $d['name_en'], 'name_bn' => $d['name_bn']]
            );
        }

        $designations = [
            ['code' => 'PRF', 'name_en' => 'Professor', 'name_bn' => 'অধ্যাপক'],
            ['code' => 'APRF', 'name_en' => 'Associate Professor', 'name_bn' => 'সহকারী অধ্যাপক'],
            ['code' => 'LCT', 'name_en' => 'Lecturer', 'name_bn' => 'লেকচারার'],
            ['code' => 'STL', 'name_en' => 'Senior Teacher', 'name_bn' => 'প্রধান শিক্ষক'],
            ['code' => 'TCH', 'name_en' => 'Teacher', 'name_bn' => 'শিক্ষক'],
            ['code' => 'ACCT', 'name_en' => 'Accountant', 'name_bn' => 'হিসাবরক্ষক'],
            ['code' => 'OFF', 'name_en' => 'Office Staff', 'name_bn' => 'অফিস সহকারী'],
            ['code' => 'LIB', 'name_en' => 'Librarian', 'name_bn' => 'গ্রন্থাগারিক'],
            ['code' => 'DRV', 'name_en' => 'Driver', 'name_bn' => 'চালক'],
            ['code' => 'WARD', 'name_en' => 'Warden', 'name_bn' => 'ওয়ার্ডেন'],
        ];
        foreach ($designations as $d) {
            Designation::firstOrCreate(['code' => $d['code']], $d + ['status' => 'active']);
        }
    }

    private function seedProgramsClassesSubjects(): void
    {
        $level = fn (string $code) => $this->levels[$code] ?? null;
        $nctb = Curriculum::where('code', 'nctb')->first();
        $cambridge = Curriculum::where('code', 'cambridge')->first();
        $university = Curriculum::where('code', 'university')->first();

        $programs = [
            // [code, name_en, level_code, curriculum_code, campus_index, dept_code]
            ['NCTB-PRI-01', 'NCTB Primary', 'primary', 'nctb', 0, null],
            ['NCTB-SEC-01', 'NCTB Secondary (SSC)', 'secondary', 'nctb', 0, null],
            ['NCTB-HSC-01', 'NCTB Higher Secondary (HSC)', 'higher_secondary', 'nctb', 0, null],
            ['CAM-I-01', 'Cambridge Primary (IGCSE Prep)', 'primary', 'cambridge', 0, null],
            ['CAM-I-02', 'Cambridge IGCSE', 'secondary', 'cambridge', 1, null],
            ['CAM-A-01', 'Cambridge AS & A Level', 'higher_secondary', 'cambridge', 1, null],
            ['BSC-CS-01', 'BSc in Computer Science & Engineering', 'undergraduate', 'university', 0, 'CSE'],
            ['BSC-EE-01', 'BSc in Electrical & Electronic Engineering', 'undergraduate', 'university', 0, 'PHY'],
            ['BBA-01', 'Bachelor of Business Administration', 'undergraduate', 'university', 0, 'ACC'],
            ['BA-ENG-01', 'BA in English', 'undergraduate', 'university', 0, 'ENG'],
            ['MSC-CS-01', 'MSc in Computer Science', 'postgraduate', 'university', 0, 'CSE'],
            ['MSC-MATH-01', 'MSc in Mathematics', 'postgraduate', 'university', 0, 'MATH'],
        ];

        $programIds = [];
        $curriculumMap = ['nctb' => $nctb, 'cambridge' => $cambridge, 'university' => $university];
        foreach ($programs as $i => [$code, $name, $levelCode, $currCode, $campusIdx, $deptCode]) {
            $curriculum = $curriculumMap[$currCode] ?? null;
            $program = Program::firstOrCreate(
                ['campus_id' => $this->campuses[$campusIdx]->id, 'code' => $code],
                [
                    'department_id' => $deptCode ? Department::where('code', $deptCode)->value('id') : null,
                    'education_level_id' => $level($levelCode)?->id,
                    'curriculum_version_id' => $curriculum ? ($this->curriculumVersions[$curriculum->id]->id ?? null) : null,
                    'slug' => strtolower(str_replace('_', '-', $code)),
                    'name_en' => $name,
                    'name_bn' => $name,
                    'duration_terms' => str_contains($levelCode, 'undergraduate') || str_contains($levelCode, 'postgraduate') ? 8 : 4,
                    'total_credits' => str_contains($levelCode, 'undergraduate') ? 140 : null,
                    'status' => 'active',
                ]
            );
            $programIds[$code] = $program->id;

            // Classes per program
            $classNames = match (true) {
                str_contains($levelCode, 'primary') => ['Grade 3', 'Grade 4', 'Grade 5'],
                str_contains($levelCode, 'secondary') => ['Grade 9', 'Grade 10'],
                str_contains($levelCode, 'higher_secondary') => ['Grade 11', 'Grade 12'],
                default => ['Year 1', 'Year 2', 'Year 3', 'Year 4'],
            };
            foreach ($classNames as $seq => $className) {
                $class = SchoolClass::firstOrCreate(
                    ['campus_id' => $this->campuses[$campusIdx]->id, 'program_id' => $program->id, 'name_en' => $className],
                    ['education_level_id' => $level($levelCode)?->id, 'name_bn' => $className, 'sequence' => $seq + 1]
                );

                // Sections + shifts
                foreach (['A', 'B'] as $secName) {
                    $shift = Shift::firstOrCreate(
                        ['campus_id' => $this->campuses[$campusIdx]->id, 'name' => 'Morning'],
                        ['starts_at' => '08:00:00', 'ends_at' => '14:30:00']
                    );
                    Section::firstOrCreate(
                        ['class_id' => $class->id, 'academic_year_id' => $this->year->id, 'name' => $secName],
                        ['shift_id' => $shift->id, 'capacity' => 45, 'status' => 'active']
                    );
                }
            }
        }

        // Subjects
        $cats = SubjectCategory::all()->keyBy('name_en');
        $subjectDefs = [
            ['BAN', 'Bangla', 'বাংলা', 'Compulsory'], ['ENG', 'English', 'ইংরেজি', 'Compulsory'],
            ['BAN2', 'Bangla Literature', 'বাংলা সাহিত্য', 'Elective'],
            ['MATH', 'Mathematics', 'গণিত', 'Compulsory'], ['PHY', 'Physics', 'পদার্থবিজ্ঞান', 'Science'],
            ['CHEM', 'Chemistry', 'রসায়ন', 'Science'], ['BIO', 'Biology', 'জীববিজ্ঞান', 'Science'],
            ['ICT', 'Information & Communication Technology', 'তথ্য ও যোগাযোগ প্রযুক্তি', 'Practical / Lab'],
            ['CS', 'Computer Science', 'কম্পিউটার বিজ্ঞান', 'Practical / Lab'],
            ['ACC', 'Accounting', 'হিসাববিজ্ঞান', 'Business'], ['FIN', 'Financial Accounting', 'ফিন্যান্সিয়াল অ্যাকাউন্টিং', 'Business'],
            ['MKT', 'Marketing', 'বিপণন', 'Business'], ['ECO', 'Economics', 'অর্থনীতি', 'Humanities'],
            ['GEO', 'Geography', 'ভূগোল', 'Humanities'], ['HIS', 'History', 'ইতিহাস', 'Humanities'],
            ['ISL', 'Islamic Studies', 'ইসলাম শিক্ষা', 'Compulsory'], ['BNG', 'Bangladesh & Global Studies', 'বাংলাদেশ ও বিশ্বসভ্যতা', 'Humanities'],
            ['PHYED', 'Physical Education', 'শারীরিক শিক্ষা', 'Elective'], ['ART', 'Fine Arts', 'চারুকলা', 'Elective'],
            ['ARAB', 'Arabic', 'আরবি', 'Language'], ['FRN', 'French', 'ফরাসি', 'Language'],
            ['SPN', 'Spanish', 'স্প্যানিশ', 'Language'], ['GER', 'German', 'জার্মান', 'Language'],
            ['STAT', 'Statistics', 'পরিসংখ্যান', 'Science'], ['ALG', 'Algebra', 'বীজগণিত', 'Compulsory'],
            ['GEO2', 'Geometry', 'জ্যামিতি', 'Compulsory'], ['TRIG', 'Trigonometry', 'ত্রিকোণমিতি', 'Compulsory'],
            ['CAL', 'Calculus', 'ক্যালকুলাস', 'Compulsory'], ['LIN', 'Linear Algebra', 'রৈখিক বীজগণিত', 'Compulsory'],
        ];
        foreach ($subjectDefs as [$code, $en, $bn, $cat]) {
            $this->subjects[$code] = Subject::firstOrCreate(
                ['code' => $code],
                ['name_en' => $en, 'name_bn' => $bn, 'subject_category_id' => $cats[$cat]?->id, 'is_credit_based' => str_contains($cat, 'Lab') || in_array($code, ['CS', 'ICT']), 'status' => 'active']
            );
        }
    }

    // ------------------------------------------------------------------

    private function seedPeople(): void
    {
        $main = $this->campuses[0];
        $departments = Department::all();
        $designations = Designation::all()->keyBy('code');
        $roles = Role::whereNull('institution_id')->pluck('id', 'key');

        $male = ['Rahim', 'Karim', 'Jamal', 'Kamal', 'Anwar', 'Faruk', 'Hasan', 'Sohel', 'Tanvir', 'Imran', 'Arif', 'Sakib', 'Nabil', 'Rafi', 'Siam', 'Towhid', 'Sabbir', 'Mahmud', 'Rashed', 'Jewel'];
        $female = ['Fatema', 'Ayesha', 'Nusrat', 'Tasnim', 'Ruma', 'Shaila', 'Farhana', 'Naznin', 'Tahmina', 'Priya', 'Ishrat', 'Sharmin', 'Laila', 'Reshma', 'Sonia', 'Tania', 'Meherun', 'Afroza', 'Jannat', 'Runa'];
        $last = ['Ahmed', 'Khan', 'Islam', 'Rahman', 'Hossain', 'Ali', 'Chowdhury', 'Uddin', 'Mia', 'Akter', 'Begum', 'Sultana', 'Khatun', 'Akhter', 'Jahan', 'Ara', 'Binte', 'Momin', 'Sarker', 'Das'];

        $mkUser = function (string $first, string $lastName, ?string $roleKey, string $phone) use ($roles) {
            $user = User::firstOrCreate(
                ['institution_id' => $this->institution->id, 'phone' => $phone],
                ['password' => Hash::make('password'), 'status' => 'active', 'must_change_password' => false]
            );
            UserProfile::firstOrCreate(
                ['user_id' => $user->id],
                ['full_name_en' => "{$first} {$lastName}", 'full_name_bn' => "{$first} {$lastName}", 'gender' => 'male']
            );
            if ($roleKey && isset($roles[$roleKey])) {
                UserRole::firstOrCreate(
                    ['user_id' => $user->id, 'role_id' => $roles[$roleKey]],
                    ['starts_on' => '2026-01-01']
                );
            }

            return $user;
        };

        // --- Employees (40) ---
        $empRoles = ['teacher', 'teacher', 'teacher', 'teacher', 'teacher', 'teacher', 'teacher', 'teacher',
            'staff', 'staff', 'staff', 'staff', 'accountant', 'hr_officer', 'librarian',
            'transport_officer', 'hostel_manager', 'admission_officer', 'exam_officer', 'cashier'];
        $empDesignations = ['LCT', 'APRF', 'PRF', 'TCH', 'STL', 'TCH', 'LCT', 'APRF',
            'OFF', 'OFF', 'OFF', 'ACCT', 'ACCT', 'OFF', 'LIB', 'OFF', 'OFF', 'OFF', 'OFF', 'OFF'];

        for ($i = 0; $i < 40; $i++) {
            $gender = $i % 3 === 0 ? 'female' : 'male';
            $first = $gender === 'female' ? $female[$i % count($female)] : $male[$i % count($male)];
            $lastName = $last[($i * 7 + 3) % count($last)];
            $phone = '017'.str_pad((string) (10000000 + $i * 13), 8, '0', STR_PAD_LEFT);
            $dept = $departments[$i % max(1, $departments->count())];
            $roleKey = $empRoles[$i % count($empRoles)];
            $user = $mkUser($first, $lastName, $roleKey, $phone);
            UserCampusAssignment::firstOrCreate(
                ['user_id' => $user->id, 'campus_id' => $main->id],
                ['access_level' => 'member']
            );
            $employee = Employee::firstOrCreate(
                ['employee_no' => 'EMP-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)],
                [
                    'user_id' => $user->id, 'campus_id' => $main->id,
                    'department_id' => $dept?->id, 'designation_id' => $designations[$empDesignations[$i % count($empDesignations)]]?->id,
                    'joined_on' => '2024-01-15', 'status' => 'active',
                ]
            );
            $this->employees[] = $employee;
        }

        // Key admin users
        $admins = [
            ['principal', 'Dr. Salma Khatun', 'Principal'],
            ['registrar', 'Mohammad Rahim Uddin', 'Registrar'],
            ['finance_controller', 'Farhana Yeasmin', 'Finance Controller'],
            ['hr_manager', 'Kamal Hossain', 'HR Manager'],
        ];
        foreach ($admins as $i => [$roleKey, $name, $title]) {
            $phone = '018'.str_pad((string) (20000000 + $i), 8, '0', STR_PAD_LEFT);
            [$first, $lastName] = explode(' ', $name, 2);
            $user = $mkUser($first, $lastName, $roleKey, $phone);
            UserCampusAssignment::firstOrCreate(['user_id' => $user->id, 'campus_id' => $main->id], ['access_level' => 'admin']);
        }

        // --- Students (120) + guardians ---
        $sections = Section::with('class.program')->get();
        for ($i = 0; $i < 120; $i++) {
            $gender = $i % 2 === 0 ? 'female' : 'male';
            $first = $gender === 'female' ? $female[($i * 5 + 1) % count($female)] : $male[($i * 5 + 2) % count($male)];
            $lastName = $last[($i * 11 + 5) % count($last)];
            $phone = '019'.str_pad((string) (30000000 + $i * 17), 8, '0', STR_PAD_LEFT);
            $user = $mkUser($first, $lastName, 'student', $phone);
            UserCampusAssignment::firstOrCreate(['user_id' => $user->id, 'campus_id' => $main->id], ['access_level' => 'member']);
            $student = Student::firstOrCreate(
                ['student_no' => 'STU-'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT)],
                ['institution_id' => $this->institution->id, 'user_id' => $user->id, 'status' => 'active', 'admitted_on' => '2026-01-10']
            );
            $this->students[] = $student;

            // Enrollment into a rotating section
            $section = $sections[$i % max(1, $sections->count())];
            $enrollment = StudentEnrollment::firstOrCreate(
                ['student_id' => $student->id, 'academic_year_id' => $this->year->id, 'program_id' => $section->class?->program_id],
                [
                    'campus_id' => $section->class?->campus_id ?? $main->id,
                    'class_id' => $section->class_id, 'section_id' => $section->id,
                    'roll_no' => 'R-'.($i + 1), 'status' => 'active', 'started_on' => '2026-01-10',
                ]
            );
            $this->enrollments[] = $enrollment;

            // Guardian for ~60%
            if ($i % 5 !== 4) {
                $gPhone = '016'.str_pad((string) (40000000 + $i * 19), 8, '0', STR_PAD_LEFT);
                $guardianUser = $mkUser($gender === 'female' ? $male[$i % count($male)] : $female[$i % count($female)], $lastName, 'parent', $gPhone);
                UserCampusAssignment::firstOrCreate(['user_id' => $guardianUser->id, 'campus_id' => $main->id], ['access_level' => 'member']);
                $guardian = Guardian::firstOrCreate(
                    ['phone' => $gPhone],
                    ['user_id' => $guardianUser->id, 'name' => $guardianUser->profile?->full_name_en ?? $first.' '.$lastName, 'phone' => $gPhone, 'occupation' => 'Business']
                );
                StudentGuardian::firstOrCreate(
                    ['student_id' => $student->id, 'guardian_id' => $guardian->id],
                    ['relation' => $i % 2 === 0 ? 'Father' : 'Mother', 'is_primary' => true, 'is_emergency' => true, 'can_pay' => true, 'verified_at' => now()]
                );
            }
        }
    }

    // ------------------------------------------------------------------

    private function seedAcademicsOperations(): void
    {
        $teachers = array_slice($this->employees, 0, 24);
        $sections = Section::with('class.program')->get();
        $subjects = array_values($this->subjects);
        $roles = ['subject_teacher', 'class_teacher'];

        foreach ($sections->take(30) as $sIdx => $section) {
            // 2-3 subject teachers per section
            for ($j = 0; $j < 3; $j++) {
                $teacher = $teachers[($sIdx * 3 + $j) % count($teachers)];
                TeacherAssignment::firstOrCreate(
                    [
                        'employee_id' => $teacher->id,
                        'academic_year_id' => $this->year->id,
                        'section_id' => $section->id,
                        'subject_id' => $subjects[($sIdx + $j) % count($subjects)]->id,
                    ],
                    [
                        'campus_id' => $section->class?->campus_id,
                        'class_id' => $section->class_id,
                        'role' => $j === 0 ? 'class_teacher' : 'subject_teacher',
                        'status' => 'active',
                    ]
                );
            }
        }

        // Attendance: last 5 school days for first 10 sections
        $statuses = ['present' => 0.88, 'absent' => 0.06, 'late' => 0.04, 'leave' => 0.02];
        $schoolDays = collect(range(1, 5))->map(fn ($d) => now()->subWeekdays($d)->toDateString());
        $sessionCount = 0;
        foreach ($sections->take(10) as $section) {
            $enrollments = StudentEnrollment::where('section_id', $section->id)->where('status', 'active')->get();
            foreach ($schoolDays as $date) {
                $session = \App\Models\AttendanceSession::firstOrCreate(
                    ['campus_id' => $section->class?->campus_id, 'section_id' => $section->id, 'session_date' => $date, 'subject_id' => null],
                    ['status' => 'closed', 'employee_id' => null]
                );
                foreach ($enrollments as $enrollment) {
                    $r = mt_rand(1, 100);
                    $status = $r <= 88 ? 'present' : ($r <= 94 ? 'late' : ($r <= 98 ? 'absent' : 'leave'));
                    StudentAttendance::firstOrCreate(
                        ['session_id' => $session->id, 'enrollment_id' => $enrollment->id],
                        ['status' => $status]
                    );
                }
                $sessionCount++;
            }
        }
        $this->command?->info("Attendance: {$sessionCount} sessions.");
    }

    // ------------------------------------------------------------------

    private function seedFinance(): void
    {
        // Fee categories + types
        $categories = [
            ['name_en' => 'Tuition', 'name_bn' => 'tuition'],
            ['name_en' => 'Admission', 'name_bn' => 'admission'],
            ['name_en' => 'Exam', 'name_bn' => 'exam'],
            ['name_en' => 'Library', 'name_bn' => 'library'],
            ['name_en' => 'Transport', 'name_bn' => 'transport'],
            ['name_en' => 'Hostel', 'name_bn' => 'hostel'],
            ['name_en' => 'Other', 'name_bn' => 'other'],
        ];
        $catIds = [];
        foreach ($categories as $c) {
            $catIds[$c['name_en']] = \App\Models\FeeCategory::firstOrCreate(['name_en' => $c['name_en']], ['name_bn' => $c['name_bn']])->id;
        }

        $feeTypes = [
            ['TUITION', 'Tuition Fee', 'definition', 1200000, true],
            ['ADM', 'Admission Fee', 'definition', 500000, false],
            ['EXAM', 'Examination Fee', 'exam', 150000, true],
            ['LIB', 'Library Fee', 'library', 50000, true],
            ['TRN', 'Transport Fee', 'transport', 80000, true],
            ['HST', 'Hostel Fee', 'hostel', 250000, true],
            ['DEV', 'Development Fee', 'other', 100000, false],
            ['LAB', 'Lab Fee', 'exam', 75000, true],
        ];
        $typeIds = [];
        foreach ($feeTypes as [$code, $name, $cat, $amount, $recurring]) {
            $typeIds[$code] = FeeType::firstOrCreate(
                ['code' => $code],
                ['category_id' => $catIds[ucfirst($cat)] ?? $catIds['Other'], 'name_en' => $name, 'name_bn' => $name, 'is_recurring' => $recurring, 'is_system' => false, 'status' => 'active']
            )->id;
        }

        // Structures per program
        $programs = Program::where('status', 'active')->get();
        $structureIds = [];
        foreach ($programs as $program) {
            $structure = FeeStructure::firstOrCreate(
                ['campus_id' => $program->campus_id, 'academic_year_id' => $this->year->id, 'program_id' => $program->id, 'name' => $program->name_en.' Fee Structure'],
                ['status' => 'active']
            );
            $structureIds[$program->id] = $structure->id;
            foreach ([['TUITION', 1200000], ['ADM', 500000], ['EXAM', 150000], ['LIB', 50000], ['DEV', 100000]] as [$code, $amount]) {
                FeeStructureItem::firstOrCreate(
                    ['structure_id' => $structure->id, 'fee_type_id' => $typeIds[$code]],
                    ['amount_poisha' => $amount, 'frequency' => $code === 'TUITION' ? 'monthly' : 'one_time', 'due_day' => 10]
                );
            }
        }

        // Assign structures + invoices + payments
        $cash = PaymentMethod::where('key', 'cash')->first();
        $bkash = PaymentMethod::where('key', 'bkash')->first() ?? $cash;
        $invoiceSeq = 1;
        $paidCount = 0;
        foreach ($this->enrollments as $i => $enrollment) {
            $programId = $enrollment->program_id;
            if (! isset($structureIds[$programId])) {
                continue;
            }
            \App\Models\StudentFeeAssignment::firstOrCreate(
                ['enrollment_id' => $enrollment->id, 'structure_id' => $structureIds[$programId]],
                ['effective_from' => '2026-01-01']
            );

            // Invoice for ~70% of students
            if ($i % 10 < 7) {
                $student = $enrollment->student;
                $items = [
                    ['TUITION', 1200000, 'Tuition — First Term'],
                    ['ADM', 500000, 'Admission Fee'],
                    ['EXAM', 150000, 'Examination Fee'],
                ];
                $total = array_sum(array_column($items, 1));
                $paid = $i % 3 === 0 ? $total : ($i % 3 === 1 ? (int) ($total * 0.5) : 0);
                $status = $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'issued');
                $invoice = Invoice::firstOrCreate(
                    ['invoice_no' => 'INV-2026-'.str_pad((string) $invoiceSeq++, 5, '0', STR_PAD_LEFT)],
                    [
                        'institution_id' => $this->institution->id,
                        'campus_id' => $enrollment->campus_id,
                        'student_id' => $student->id, 'enrollment_id' => $enrollment->id,
                        'billing_name_snapshot' => $student->user?->profile?->full_name_en ?? $student->student_no,
                        'status' => $status,
                        'issue_date' => '2026-01-15', 'due_date' => '2026-02-15',
                        'total_poisha' => $total, 'paid_poisha' => $paid,
                        'discount_poisha' => 0, 'balance_poisha' => $total - $paid,
                    ]
                );
                foreach ($items as [$code, $amount, $desc]) {
                    InvoiceItem::firstOrCreate(
                        ['invoice_id' => $invoice->id, 'fee_type_id' => $typeIds[$code]],
                        ['description' => $desc, 'qty' => 1, 'unit_poisha' => $amount, 'discount_poisha' => 0, 'total_poisha' => $amount]
                    );
                }
                if ($paid > 0) {
                    $payment = Payment::firstOrCreate(
                        ['receipt_no' => 'RCP-2026-'.str_pad((string) ($invoiceSeq * 7), 5, '0', STR_PAD_LEFT)],
                        [
                            'campus_id' => $enrollment->campus_id,
                            'institution_id' => $this->institution->id,
                            'payer_name' => $student->user?->profile?->full_name_en ?? 'Student',
                            'method_id' => $i % 4 === 0 ? $bkash?->id : $cash?->id,
                            'amount_poisha' => $paid, 'status' => 'verified',
                            'received_at' => '2026-01-20',
                        ]
                    );
                    PaymentAllocation::firstOrCreate(
                        ['payment_id' => $payment->id, 'invoice_id' => $invoice->id],
                        ['amount_poisha' => $paid]
                    );
                    $paidCount++;
                }
            }
        }
        $this->command?->info("Finance: {$paidCount} payments.");
    }

    // ------------------------------------------------------------------

    private function seedCommunications(): void
    {
        $announcements = [
            ['notice', 'Academic Year 2026 Begins', 'academic year 2026 has begun. classes resume on 5 january.', '2026-01-03'],
            ['news', 'New Cambridge IGCSE Batch Admission Open', 'admission is now open for the cambridge igcse program at gulshan campus.', '2026-01-10'],
            ['circular', 'Exam Routine Published — First Term', 'the first term examination routine has been published. check your class teacher.', '2026-03-15'],
            ['event', 'Annual Sports Day 2026', 'annual sports day will be held on 15 february at the main playground.', '2026-02-01'],
            ['notice', 'Library Timings Updated', 'the library will remain open 8am–4pm on all working days.', '2026-01-20'],
            ['news', 'Science Fair Winners Announced', 'congratulations to our science fair winners from grade 10.', '2026-02-20'],
        ];
        foreach ($announcements as [$type, $title, $body, $date]) {
            Announcement::firstOrCreate(
                ['title' => $title],
                [
                    'institution_id' => $this->institution->id,
                    'type' => $type, 'title_bn' => $title, 'body' => $body, 'body_bn' => $body,
                    'status' => 'published', 'published_at' => $date.' 10:00:00',
                    'created_by' => User::where('institution_id', $this->institution->id)->value('id'),
                ]
            );
        }

        $events = [
            ['Founders Day', 'event', '2026-01-20', '2026-01-20'],
            ['Midterm Exams Begin', 'exam', '2026-03-01', '2026-03-15'],
            ['Pohela Boishakh', 'holiday', '2026-04-14', '2026-04-14'],
            ['Sports Day', 'event', '2026-02-15', '2026-02-15'],
            ['Parent-Teacher Meeting', 'meeting', '2026-04-25', '2026-04-26'],
            ['Annual Exam', 'exam', '2026-11-01', '2026-11-30'],
        ];
        foreach ($events as [$title, $type, $start, $end]) {
            \App\Models\AcademicCalendarEvent::firstOrCreate(
                ['academic_year_id' => $this->year->id, 'title' => $title, 'starts_on' => $start],
                ['campus_id' => $this->campuses[0]->id, 'type' => $type, 'ends_on' => $end]
            );
        }

        // Admission sessions (open)
        AdmissionSession::firstOrCreate(
            ['academic_year_id' => $this->year->id, 'campus_id' => $this->campuses[0]->id, 'name' => '2026 Admission — Main Campus'],
            ['opens_on' => '2026-01-01', 'closes_on' => '2027-06-30', 'status' => 'open']
        );
        AdmissionSession::firstOrCreate(
            ['academic_year_id' => $this->year->id, 'campus_id' => $this->campuses[1]->id, 'name' => '2026 Admission — Gulshan Campus'],
            ['opens_on' => '2026-01-15', 'closes_on' => '2027-05-31', 'status' => 'open']
        );

        // Public campus events (upcoming, for /events page + homepage strip)
        $eventDefs = [
            ['Annual Sports Day', 'বার্ষিক ক্রীড়া দিবস', 'Inter-house athletics, football and cultural program.', 'Main Ground', 'sports', '+5 days', '+5 days 18:00'],
            ['National Science Fair', 'জাতীয় বিজ্ঞান মেলা', 'Student projects and exhibitions from all programs.', 'Science Block', 'academic', '+12 days', '+12 days 16:00'],
            ['Parent-Teacher Meeting', 'অভিভাবক-শিক্ষক সভা', 'Discuss student progress and upcoming exams.', 'Conference Hall', 'meeting', '+20 days', '+20 days 15:00'],
            ['Pohela Boishakh Celebration', 'পহেলা বৈশাখ উদযাপন', 'Bengali New Year cultural program.', 'Auditorium', 'cultural', '+35 days', '+35 days 17:00'],
            ['Career Guidance Workshop', 'ক্যারিয়ার নির্দেশনা কর্মশালা', 'University and career counseling for HSC & undergraduate students.', 'Seminar Room', 'workshop', '+45 days', '+45 days 14:00'],
            ['Annual Cultural Fest', 'বার্ষিক সাংস্কৃতিক উৎসব', 'Music, drama and art performances by students.', 'Main Ground', 'cultural', '+60 days', '+60 days 18:00'],
        ];
        $adminId = User::where('institution_id', $this->institution->id)->value('id');
        foreach ($eventDefs as [$en, $bn, $desc, $venue, $type, $start, $end]) {
            \App\Models\CmsEvent::firstOrCreate(
                ['title_en' => $en],
                [
                    'institution_id' => $this->institution->id,
                    'campus_id' => $this->campuses[0]->id,
                    'title_bn' => $bn,
                    'description_en' => $desc,
                    'description_bn' => $desc,
                    'venue_en' => $venue,
                    'venue_bn' => $venue,
                    'event_type' => $type,
                    'starts_at' => now()->modify($start),
                    'ends_at' => now()->modify($end),
                    'status' => 'published',
                    'published_at' => now()->subDay(),
                    'created_by' => $adminId,
                ]
            );
        }

        // Internal notices
        $admin = User::where('institution_id', $this->institution->id)->whereHas('roles', fn ($q) => $q->where('key', 'super_admin'))->first()
            ?? User::where('institution_id', $this->institution->id)->first();
        $noticeDefs = [
            ['Staff Meeting — Friday', 'all staff are required to attend the monthly staff meeting this friday at 3pm in the conference room.', 'all'],
            ['Fee Submission Deadline', 'fee submission deadline for this month is the 10th. please submit on time.', 'students'],
            ['Library Book Return Drive', 'kindly return all overdue library books by end of this week to avoid fines.', 'students'],
            ['Exam Invigilation Roster', 'the invigilation roster for the upcoming exams has been published. check your assignment.', 'staff'],
            ['Holiday Notice — Eid', 'the institution will remain closed on eid holidays as per the academic calendar.', 'all'],
        ];
        foreach ($noticeDefs as [$title, $body, $audience]) {
            $notice = Notice::firstOrCreate(
                ['title' => $title],
                [
                    'institution_id' => $this->institution->id, 'campus_id' => $this->campuses[0]->id,
                    'academic_year_id' => $this->year->id, 'title_bn' => $title, 'body' => $body, 'body_bn' => $body,
                    'audience' => $audience, 'status' => 'published', 'published_at' => now(),
                    'created_by' => $admin?->id,
                ]
            );
            // Recipients: students get student users, staff get employee users, all gets both
            $studentUserIds = array_values(array_filter(array_map(fn ($s) => $s->user_id, $this->students)));
            $staffUserIds = array_values(array_filter(array_map(fn ($e) => $e->user_id, $this->employees)));
            $userIds = match ($audience) {
                'students' => $studentUserIds,
                'staff' => $staffUserIds,
                default => array_merge(
                    $studentUserIds,
                    $staffUserIds,
                    Guardian::whereNotNull('user_id')->limit(50)->pluck('user_id')->all(),
                ),
            };
            foreach (array_slice(array_unique($userIds), 0, 150) as $userId) {
                \App\Models\NoticeRecipient::firstOrCreate(['notice_id' => $notice->id, 'user_id' => $userId]);
            }
        }
    }

    // ------------------------------------------------------------------

    private function seedLibrary(): void
    {
        $main = $this->campuses[0];
        $branch = LibraryBranch::firstOrCreate(
            ['institution_id' => $this->institution->id, 'code' => 'MAIN'],
            ['campus_id' => $main->id, 'name_en' => 'Main Library', 'name_bn' => 'মেইন লাইব্রেরি', 'is_main' => true, 'status' => 'active']
        );

        $catNames = ['Fiction', 'Science', 'History', 'Religion', 'Children', 'Reference', 'Academic'];
        $cats = [];
        foreach ($catNames as $name) {
            $cats[] = BookCategory::firstOrCreate(['institution_id' => $this->institution->id, 'name_en' => $name], ['name_bn' => $name]);
        }

        $authors = ['Humayun Ahmed', 'Zahir Raihan', 'Sher-e-Bangla', 'Hossain Ahmed', 'Rokeya Sakhawat', 'Sufia Kamal', 'Jasimuddin', 'Kazi Nazrul Islam'];
        $authorIds = [];
        foreach ($authors as $name) {
            $authorIds[] = BookAuthor::firstOrCreate(['institution_id' => $this->institution->id, 'name' => $name], ['name_bn' => $name])->id;
        }
        $publishers = ['Ahmed Publishing House', 'Bangla Academy', 'University Press', 'NCTB', 'Oxford University Press'];
        $pubIds = [];
        foreach ($publishers as $name) {
            $pubIds[] = BookPublisher::firstOrCreate(['institution_id' => $this->institution->id, 'name' => $name], ['name_bn' => $name])->id;
        }

        $bookTitles = [
            ['Nover Shomoy', 'নতুন সময়', 'Fiction'], ['Brihottor R Blood', 'বৃহত্তর রক্ত', 'Fiction'],
            ['Stop Disaster', 'দুর্যোগ', 'Science'], ['Physics for Class XII', 'পদার্থবিজ্ঞান', 'Academic'],
            ['The Story of Islam', 'ইসলামের ইতিহাস', 'Religion'], ['Children\'s Rhymes', 'শিশু কবিতা', 'Children'],
            ['Oxford English Dictionary', 'অক্সফোর্ড', 'Reference'], ['Bangla Byakaran', 'বাংলা ব্যাকরণ', 'Academic'],
            ['Calculus Made Easy', 'ক্যালকুলাস', 'Academic'], ['The Art of War', 'যুদ্ধের শিল্প', 'Reference'],
            ['Poems of Kazi Nazrul', 'কবি নজরুল', 'Fiction'], ['World History', 'বিশ্ব ইতিহাস', 'History'],
            ['Chemistry Lab Manual', 'রসায়ন', 'Academic'], ['Biology Essentials', 'জীববিজ্ঞান', 'Academic'],
            ['Mathematics Problem Book', 'গণিত', 'Academic'], ['Modern Physics', 'আধুনিক পদার্থবিজ্ঞান', 'Science'],
            ['Islamic Studies Textbook', 'ইসলাম শিক্ষা', 'Religion'], ['English Grammar', 'ইংরেজি ব্যাকরণ', 'Academic'],
            ['Computer Fundamentals', 'কম্পিউটার', 'Academic'], ['Literature Anthology', 'সাহিত্য', 'Fiction'],
            ['Geography of Bangladesh', 'বাংলাদেশের ভূগোল', 'History'], ['Economics Principles', 'অর্থনীতি', 'Academic'],
            ['Statistics Handbook', 'পরিসংখ্যান', 'Academic'], ['Accounting Basics', 'হিসাববিজ্ঞান', 'Academic'],
            ['Marketing 101', 'বিপণন', 'Academic'], ['Debdas', 'দেবদাস', 'Fiction'],
            ['Shesher Kobita', 'শেষের কবিতা', 'Fiction'], ['Gitanjali', 'গীতাঞ্জলি', 'Fiction'],
        ];

        $bookIds = [];
        for ($i = 0; $i < count($bookTitles); $i++) {
            [$en, $bn, $catName] = $bookTitles[$i];
            $cat = collect($cats)->firstWhere('name_en', $catName) ?? $cats[0];
            $book = Book::firstOrCreate(
                ['institution_id' => $this->institution->id, 'title_en' => $en],
                [
                    'library_branch_id' => $branch->id, 'category_id' => $cat->id,
                    'publisher_id' => $pubIds[$i % count($pubIds)],
                    'title_bn' => $bn, 'language' => 'bn', 'status' => 'active',
                    'publication_year' => 2018 + ($i % 7),
                ]
            );
            $bookIds[] = $book->id;
            for ($c = 0; $c < 2 + ($i % 3); $c++) {
                BookCopy::firstOrCreate(
                    ['book_id' => $book->id, 'accession_no' => 'ACC-'.str_pad((string) ($i * 10 + $c + 1), 5, '0', STR_PAD_LEFT)],
                    ['institution_id' => $this->institution->id, 'library_branch_id' => $branch->id, 'status' => 'available', 'condition' => 'good', 'acquired_on' => '2025-06-01']
                );
            }
        }

        // Memberships for students + staff
        $memberSeq = 1;
        foreach ($this->students as $student) {
            LibraryMembership::firstOrCreate(
                ['member_type' => 'student', 'student_id' => $student->id],
                ['institution_id' => $this->institution->id, 'library_branch_id' => $branch->id, 'membership_no' => 'LM-S-'.str_pad((string) $memberSeq++, 5, '0', STR_PAD_LEFT), 'status' => 'active', 'issued_on' => '2026-01-10']
            );
        }
        foreach ($this->employees as $employee) {
            LibraryMembership::firstOrCreate(
                ['member_type' => 'staff', 'user_id' => $employee->user_id],
                ['institution_id' => $this->institution->id, 'library_branch_id' => $branch->id, 'membership_no' => 'LM-T-'.str_pad((string) $memberSeq++, 5, '0', STR_PAD_LEFT), 'status' => 'active', 'issued_on' => '2026-01-10']
            );
        }

        // Issues for ~40 members, skipping copies/members that already have an active issue
        $copies = BookCopy::whereDoesntHave('issues', fn ($q) => $q->whereIn('status', ['issued']))->get();
        $memberships = LibraryMembership::where('status', 'active')
            ->whereDoesntHave('issues', fn ($q) => $q->whereIn('status', ['issued']))
            ->get();
        for ($i = 0; $i < min(40, $copies->count(), $memberships->count()); $i++) {
            $copy = $copies[$i];
            $copy->update(['status' => 'issued']);
            BookIssue::firstOrCreate(
                ['book_copy_id' => $copy->id, 'library_membership_id' => $memberships[$i]->id],
                ['institution_id' => $this->institution->id, 'issued_by' => User::where('institution_id', $this->institution->id)->value('id'), 'issued_at' => now()->subDays(10 + $i % 20), 'due_at' => now()->addDays(4 - ($i % 15)), 'status' => $i % 7 === 0 ? 'returned' : 'issued']
            );
            if ($i % 7 === 0) {
                $copy->update(['status' => 'available']);
            }
        }
        // A few overdue fines
        foreach (BookIssue::where('status', 'issued')->where('due_at', '<', now())->limit(5)->get() as $issue) {
            LibraryFine::firstOrCreate(
                ['library_membership_id' => $issue->library_membership_id, 'fine_type' => 'overdue'],
                ['institution_id' => $this->institution->id, 'amount_poisha' => 5000, 'status' => 'pending']
            );
        }
    }

    // ------------------------------------------------------------------

    private function seedTransport(): void
    {
        $main = $this->campuses[0];
        $vehicles = [
            ['BUS-01', 'bus', 45, 'Dhaka-CH-1234', 'Hino RK', 'White'],
            ['BUS-02', 'bus', 45, 'Dhaka-CH-5678', 'Toyota Coaster', 'White'],
            ['VAN-01', 'van', 12, 'Dhaka-DH-9012', 'Toyota Hiace', 'Silver'],
            ['CAR-01', 'car', 5, 'Dhaka-DH-3456', 'Toyota Innova', 'Black'],
        ];
        $vehicleIds = [];
        foreach ($vehicles as [$no, $type, $cap, $reg, $model, $color]) {
            $vehicleIds[] = Vehicle::firstOrCreate(
                ['institution_id' => $this->institution->id, 'vehicle_no' => $no],
                ['campus_id' => $main->id, 'type' => $type, 'capacity' => $cap, 'registration_no' => $reg, 'make_model' => $model, 'color' => $color, 'status' => 'active', 'insurance_expiry_on' => '2027-06-30', 'fitness_expiry_on' => '2027-06-30']
            )->id;
        }

        $drivers = ['Habibur Rahman', 'Abdul Malek', 'Saidur Islam', 'Rabiul Hassan'];
        for ($i = 0; $i < 4; $i++) {
            Driver::firstOrCreate(
                ['institution_id' => $this->institution->id, 'phone' => '017'.str_pad((string) (50000000 + $i * 7), 8, '0', STR_PAD_LEFT)],
                ['name' => $drivers[$i], 'name_bn' => $drivers[$i], 'phone' => '017'.str_pad((string) (50000000 + $i * 7), 8, '0', STR_PAD_LEFT), 'license_no' => 'DL-'.($i + 1), 'license_expiry_on' => '2027-12-31', 'status' => 'active']
            );
        }

        $routeDefs = [
            ['RT-01', 'Gulshan Route', 'Gulshan-1 → Mohakhali → Farmgate', 'loop', 12.5, 150000],
            ['RT-02', 'Banani Route', 'Banani → Baridhara → Motijheel', 'loop', 10.0, 120000],
            ['RT-03', 'Uttara Route', 'Uttara Sector 7 → Sector 10 → Airport', 'one_way', 15.0, 180000],
        ];
        $stopNames = ['Gulshan-1', 'Gulshan-2', 'Mohakhali', 'Farmgate', 'Banani', 'Baridhara', 'Motijheel', 'Uttara-7', 'Uttara-10', 'Airport'];
        $stopIds = [];
        foreach ($stopNames as $name) {
            $stopIds[$name] = TransportStop::firstOrCreate(
                ['institution_id' => $this->institution->id, 'name_en' => $name],
                ['name_bn' => $name, 'address' => $name.', Dhaka']
            )->id;
        }

        foreach ($routeDefs as $i => [$code, $name, $desc, $dir, $km, $fee]) {
            $route = TransportRoute::firstOrCreate(
                ['institution_id' => $this->institution->id, 'code' => $code],
                ['campus_id' => $main->id, 'name_en' => $name, 'name_bn' => $name, 'direction' => $dir, 'distance_km' => $km, 'monthly_fee_poisha' => $fee, 'status' => 'active']
            );
            $stops = array_slice($stopNames, $i * 3, 4);
            foreach ($stops as $seq => $stopName) {
                TransportRouteStop::firstOrCreate(
                    ['transport_route_id' => $route->id, 'transport_stop_id' => $stopIds[$stopName]],
                    ['sequence' => $seq + 1, 'pickup_time' => '07:'.str_pad((string) (30 + $seq * 7), 2, '0', STR_PAD_LEFT).':00', 'drop_time' => '15:'.str_pad((string) (30 + $seq * 7), 2, '0', STR_PAD_LEFT).':00']
                );
            }
        }

        // Allocations for ~50 students
        $routes = TransportRoute::where('status', 'active')->get();
        $allStops = TransportStop::all();
        for ($i = 0; $i < min(50, count($this->students)); $i++) {
            $route = $routes[$i % count($routes)];
            \App\Models\StudentTransportAllocation::firstOrCreate(
                ['student_id' => $this->students[$i]->id, 'transport_route_id' => $route->id],
                ['institution_id' => $this->institution->id, 'transport_stop_id' => $allStops[$i % count($allStops)]->id, 'vehicle_id' => $vehicleIds[$i % 4], 'allocated_on' => '2026-01-05', 'monthly_fee_poisha' => 120000, 'status' => 'active']
            );
        }
    }

    // ------------------------------------------------------------------

    private function seedHostel(): void
    {
        $main = $this->campuses[0];
        $hostels = [
            ['code' => 'H-A', 'name_en' => 'Ashoka Hall', 'name_bn' => 'অশোক হল', 'type' => 'boys'],
            ['code' => 'H-S', 'name_en' => 'Shapla Hall', 'name_bn' => 'শাপলা হল', 'type' => 'girls'],
        ];
        $bedIds = [];
        foreach ($hostels as $h) {
            $hostel = Hostel::firstOrCreate(
                ['institution_id' => $this->institution->id, 'code' => $h['code']],
                ['campus_id' => $main->id, 'name_en' => $h['name_en'], 'name_bn' => $h['name_bn'], 'type' => $h['type'], 'address' => $main->address, 'warden_name' => 'Warden', 'status' => 'active']
            );
            for ($b = 0; $b < 3; $b++) {
                $building = HostelBuilding::firstOrCreate(
                    ['hostel_id' => $hostel->id, 'code' => 'BLD-'.$b],
                    ['name_en' => 'Block '.chr(65 + $b), 'floors' => 3, 'status' => 'active']
                );
                for ($r = 0; $r < 4; $r++) {
                    $room = HostelRoom::firstOrCreate(
                        ['hostel_building_id' => $building->id, 'room_no' => ($b + 1).($r + 1).'0'.($r + 1)],
                        ['type' => 'double', 'capacity' => 2, 'monthly_fee_poisha' => 250000, 'status' => 'active']
                    );
                    for ($bed = 1; $bed <= 2; $bed++) {
                        $bedIds[] = HostelBed::firstOrCreate(
                            ['hostel_room_id' => $room->id, 'bed_no' => (string) $bed],
                            ['monthly_fee_poisha' => 250000, 'status' => 'available']
                        )->id;
                    }
                }
            }
        }

        // Allocate ~55 students
        $allocated = 0;
        foreach ($this->students as $i => $student) {
            if ($allocated >= 55) {
                break;
            }
            $bedId = $bedIds[$i % count($bedIds)];
            HostelAllocation::firstOrCreate(
                ['student_id' => $student->id, 'hostel_bed_id' => $bedId],
                ['institution_id' => $this->institution->id, 'allocated_on' => '2026-01-05', 'monthly_fee_poisha' => 250000, 'status' => 'active']
            );
            HostelBed::where('id', $bedId)->update(['status' => 'occupied']);
            $allocated++;
        }

        // Visitors, attendance, complaints
        $allocations = HostelAllocation::with('bed.room.building.hostel')->where('status', 'active')->take(20)->get();
        $adminId = User::where('institution_id', $this->institution->id)->value('id');
        foreach ($allocations->take(15) as $a) {
            HostelVisitor::firstOrCreate(
                ['visitor_name' => 'Visitor '.substr($a->id, -4), 'hostel_allocation_id' => $a->id],
                ['hostel_id' => $a->hostel?->id, 'relation' => 'Father', 'in_at' => now()->subHours(2), 'out_at' => now()->subHour(), 'logged_by' => $adminId]
            );
            HostelAttendance::firstOrCreate(
                ['hostel_allocation_id' => $a->id, 'att_date' => now()->toDateString()],
                ['status' => 'present']
            );
        }
        HostelComplaint::firstOrCreate(
            ['subject' => 'Water supply issue in Block A'],
            ['student_id' => $this->students[0]->id ?? null, 'hostel_id' => Hostel::first()?->id, 'description' => 'No water supply since morning.', 'priority' => 'high', 'status' => 'open', 'raised_by' => $adminId]
        );
    }

    // ------------------------------------------------------------------

    private function seedExams(): void
    {
        $main = $this->campuses[0];
        $term = AcademicTerm::where('academic_year_id', $this->year->id)->where('kind', 'term')->first();
        $session = ExaminationSession::firstOrCreate(
            ['academic_year_id' => $this->year->id, 'name' => '2026 First Term Examination'],
            ['campus_id' => $main->id, 'term_id' => $term?->id, 'status' => 'completed']
        );

        $examType = \App\Models\ExamType::where('code', 'FINAL')->first() ?? \App\Models\ExamType::first();
        $programs = Program::where('status', 'active')->limit(3)->get();
        $classes = SchoolClass::whereIn('program_id', $programs->pluck('id'))->get();
        $subjectIds = array_slice(array_keys($this->subjects), 0, 4);

        $examCount = 0;
        foreach ($classes->take(6) as $class) {
            $exam = Exam::firstOrCreate(
                ['session_id' => $session->id, 'program_id' => $class->program_id, 'class_id' => $class->id, 'name' => $class->name_en.' Final Examination'],
                ['exam_type_id' => $examType?->id, 'status' => 'completed']
            );
            $examSubjectIds = [];
            foreach ($subjectIds as $sIdx => $subjectCode) {
                $es = ExamSubject::firstOrCreate(
                    ['exam_id' => $exam->id, 'subject_id' => $this->subjects[$subjectCode]->id],
                    ['scheduled_at' => '2026-03-10 09:00:00']
                );
                $examSubjectIds[] = $es->id;
            }

            // Candidates: enrollments in this class
            $enrollments = StudentEnrollment::where('class_id', $class->id)->where('status', 'active')->limit(30)->get();
            foreach ($enrollments as $i => $enrollment) {
                $candidate = ExamCandidate::firstOrCreate(
                    ['exam_id' => $exam->id, 'enrollment_id' => $enrollment->id],
                    ['admit_card_no' => 'ADM-'.str_pad((string) ($examCount * 100 + $i + 1), 6, '0', STR_PAD_LEFT)]
                );
                $total = 0;
                foreach ($examSubjectIds as $esId) {
                    $marks = rand(45, 95);
                    $total += $marks;
                    StudentSubjectResult::firstOrCreate(
                        ['candidate_id' => $candidate->id, 'exam_subject_id' => $esId],
                        ['total_marks' => $marks, 'letter' => $marks >= 80 ? 'A+' : ($marks >= 70 ? 'A' : ($marks >= 60 ? 'A-' : ($marks >= 50 ? 'B' : ($marks >= 40 ? 'C' : 'F')))), 'grade_point' => $marks >= 80 ? 5.0 : ($marks >= 70 ? 4.0 : ($marks >= 60 ? 3.5 : ($marks >= 50 ? 3.0 : ($marks >= 40 ? 2.0 : 0.0)))), 'is_pass' => $marks >= 40, 'calc_version' => 1]
                    );
                }
                $avg = $enrollments->count() > 0 ? round($total / count($examSubjectIds) / 20, 2) : 0;
                StudentExamResult::firstOrCreate(
                    ['candidate_id' => $candidate->id],
                    ['total_marks' => $total, 'gpa' => min(5.0, $avg), 'result_status' => 'pass', 'rank' => $i + 1, 'calc_version' => 1]
                );
            }
            \App\Models\ResultPublication::firstOrCreate(
                ['exam_id' => $exam->id],
                ['published_at' => '2026-03-20 10:00:00']
            );
            $examCount++;
        }
        $this->command?->info("Exams: {$examCount} exams seeded.");
    }
}
