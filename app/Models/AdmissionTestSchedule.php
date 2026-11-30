<?php

namespace App\Models;

class AdmissionTestSchedule extends UlidModel
{
    protected $table = 'admission_test_schedules';

    protected $fillable = ['session_id', 'name', 'test_date', 'starts_at', 'max_marks'];

    protected function casts(): array
    {
        return ['test_date' => 'date', 'starts_at' => 'datetime', 'max_marks' => 'integer'];
    }
}
