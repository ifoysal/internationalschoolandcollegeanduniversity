<?php

namespace App\Models;

class StudentScholarship extends UlidModel
{
    protected $table = "student_scholarships";

    protected $guarded = [];

    public function enrollment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(StudentEnrollment::class); }
    public function scholarship(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Scholarship::class); }
    protected $casts = ["amount_poisha" => "integer", "percent_bp" => "integer", "effective_from" => "date", "effective_to" => "date"];
}
