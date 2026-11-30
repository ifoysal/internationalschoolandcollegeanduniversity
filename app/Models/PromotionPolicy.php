<?php

namespace App\Models;

class PromotionPolicy extends UlidModel
{
    protected $table = 'promotion_policies';

    protected $fillable = ['program_id', 'name', 'effective_from', 'min_attendance_pct', 'min_gpa'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'min_attendance_pct' => 'decimal:2', 'min_gpa' => 'decimal:2'];
    }
}