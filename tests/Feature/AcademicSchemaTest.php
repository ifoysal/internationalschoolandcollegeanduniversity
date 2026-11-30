<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Curriculum;
use App\Models\CurriculumVersion;
use App\Models\Department;
use App\Models\EducationLevel;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\Program;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\SubjectCategory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_academic_chain_creates(): void
    {
        $inst = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $campus = Campus::create([
            'institution_id' => $inst->id, 'code' => 'M', 'name_en' => 'Main',
            'type' => 'mixed', 'status' => 'active',
        ]);
        $level = EducationLevel::create(['code' => 'secondary', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $year = AcademicYear::create([
            'institution_id' => $inst->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open',
        ]);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'SCI', 'name_en' => 'Science']);
        $dept = Department::create(['campus_id' => $campus->id, 'faculty_id' => $faculty->id, 'code' => 'PHY', 'name_en' => 'Physics']);
        $curriculum = Curriculum::create(['code' => 'nctb', 'name_en' => 'NCTB']);
        $version = CurriculumVersion::create(['curriculum_id' => $curriculum->id, 'version' => '2024']);
        Subject::create(['code' => 'PHY101', 'name_en' => 'Physics', 'is_credit_based' => false]);
        SubjectCategory::create(['name_en' => 'Science']);

        $program = Program::create([
            'campus_id' => $campus->id, 'department_id' => $dept->id,
            'education_level_id' => $level->id, 'curriculum_version_id' => $version->id,
            'code' => 'HSC-SCI', 'name_en' => 'HSC Science', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $campus->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 11', 'sequence' => 1,
        ]);
        $section = Section::create([
            'class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A',
        ]);

        $this->assertSame($class->id, $section->class_id);
        $this->assertSame($program->id, $class->program_id);
        $this->assertSame($campus->id, $class->campus_id);
        $this->assertSame('open', $year->status);
    }

    public function test_unique_constraints_hold(): void
    {
        $inst = Institution::create(['name_en' => 'I', 'status' => 'active']);
        AcademicYear::create([
            'institution_id' => $inst->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);

        $this->expectException(QueryException::class);
        AcademicYear::create([
            'institution_id' => $inst->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
    }

    public function test_seeded_reference_data_exists(): void
    {
        $this->seed(\Database\Seeders\AcademicSeeder::class);

        $this->assertEquals(6, EducationLevel::count());
        $this->assertEquals(5, Curriculum::count());
        $this->assertTrue(Curriculum::where('code', 'cambridge')->exists());
        $this->assertTrue(Curriculum::where('code', 'ib')->exists());
    }
}
