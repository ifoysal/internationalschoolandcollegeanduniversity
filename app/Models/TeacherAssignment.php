<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherAssignment extends UlidModel
{
    protected $table = 'teacher_assignments';

    protected $guarded = [];


    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Employee::class); }
    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function academicYear(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function class(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(SchoolClass::class, "class_id"); }
    public function section(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Section::class); }
    public function subject(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Subject::class); }

    public function lessonPlans(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(LessonPlan::class, "assignment_id"); }
    public function teachingMaterials(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(TeachingMaterial::class, "assignment_id"); }
}
