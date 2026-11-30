<?php

namespace App\Models;

class CourseRegistration extends UlidModel
{
    protected $table = 'course_registrations';

    protected $fillable = ['enrollment_id', 'term_id', 'subject_id', 'status', 'advisor_id', 'credits'];

    protected function casts(): array
    {
        return ['credits' => 'decimal:1'];
    }

    public function enrollment(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'enrollment_id');
    }

    public function term(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'term_id');
    }

    public function subject(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
