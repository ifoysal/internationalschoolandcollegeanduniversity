<?php

namespace App\Models;

class GradingScaleVersion extends UlidModel
{
    protected $table = 'grading_scale_versions';

    protected $fillable = ['grading_scale_id', 'version', 'effective_from', 'effective_to', 'approved_by'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'effective_to' => 'date'];
    }

    public function scale(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(GradingScale::class, "grading_scale_id");
    }

    public function rules(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GradingScaleRule::class, "version_id");
    }
}
