<?php

namespace App\Models;

class GradingScaleRule extends UlidModel
{
    protected $table = 'grading_scale_rules';

    protected $fillable = ['version_id', 'min_percent', 'max_percent', 'letter', 'grade_point', 'remark'];

    protected function casts(): array
    {
        return ['min_percent' => 'decimal:2', 'max_percent' => 'decimal:2', 'grade_point' => 'decimal:2'];
    }
}