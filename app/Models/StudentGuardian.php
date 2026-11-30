<?php

namespace App\Models;

class StudentGuardian extends UlidModel
{
    protected $table = 'student_guardians';

    protected $fillable = ['student_id', 'guardian_id', 'relation', 'is_primary', 'is_emergency', 'can_pay', 'verified_at', 'verified_by', 'ends_on'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'is_emergency' => 'boolean', 'can_pay' => 'boolean', 'verified_at' => 'datetime', 'ends_on' => 'date'];
    }

    public function student(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function guardian(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }
}
