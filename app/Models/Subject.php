<?php

namespace App\Models;

class Subject extends UlidModel
{
    protected $table = 'subjects';

    protected $fillable = ['code', 'name_en', 'name_bn', 'subject_category_id', 'is_credit_based', 'status'];

    protected function casts(): array
    {
        return ['is_credit_based' => 'boolean'];
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SubjectCategory::class, 'subject_category_id');
    }
}
