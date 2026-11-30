<?php

namespace App\Models;

class EducationLevel extends UlidModel
{
    protected $table = 'education_levels';

    protected $fillable = ['code', 'name_en', 'name_bn', 'category'];

    public function programs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Program::class);
    }

}