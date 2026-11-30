<?php

namespace App\Models;

class ScholarshipApplication extends UlidModel
{
    protected $table = "scholarship_applications";

    protected $guarded = [];

    public function scholarship(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Scholarship::class); }
    public function student(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Student::class); }
    public function reviewer(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "reviewed_by"); }
}
