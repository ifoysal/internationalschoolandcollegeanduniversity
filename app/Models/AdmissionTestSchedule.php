<?php

namespace App\Models;

class AdmissionTestSchedule extends UlidModel
{
    protected $table = 'admission_test_schedules';

    protected $fillable = ['session_id', 'name', 'test_date', 'starts_at', 'max_marks'];

    protected function casts(): array
    {
        return ['test_date' => 'date', 'max_marks' => 'integer'];
    }

    public function session(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AdmissionSession::class, 'session_id');
    }

    public function results(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionTestResult::class, 'schedule_id');
    }
}
