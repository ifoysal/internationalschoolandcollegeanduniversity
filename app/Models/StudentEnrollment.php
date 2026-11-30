<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class StudentEnrollment extends UlidModel
{
    use SoftDeletes;

    protected $table = 'student_enrollments';

    protected $fillable = ['student_id', 'campus_id', 'academic_year_id', 'program_id', 'class_id', 'section_id', 'roll_no', 'curriculum_version_id', 'status', 'started_on', 'ended_on'];

    protected function casts(): array
    {
        return ['started_on' => 'date', 'ended_on' => 'date'];
    }

    public function student(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function academicYear(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function program(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function class(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, "class_id");
    }

    public function section(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function curriculumVersion(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CurriculumVersion::class);
    }

    public function subjects(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EnrollmentSubject::class, "enrollment_id");
    }

    public function statusHistories(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EnrollmentStatusHistory::class, "enrollment_id");
    }

    public function feeAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(StudentFeeAssignment::class); }
}
