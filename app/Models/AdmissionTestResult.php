<?php

namespace App\Models;

class AdmissionTestResult extends UlidModel
{
    protected $table = 'admission_test_results';

    protected $fillable = ['schedule_id', 'application_id', 'marks', 'result'];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2'];
    }

    public function schedule(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AdmissionTestSchedule::class, 'schedule_id');
    }

    public function application(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'application_id');
    }
}
