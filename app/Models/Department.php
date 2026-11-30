<?php

namespace App\Models;

class Department extends UlidModel
{
    protected $table = 'departments';

    protected $fillable = ['faculty_id', 'campus_id', 'code', 'name_en', 'name_bn', 'head_employee_id'];

    protected function casts(): array
    {
        return [];
    }
    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function faculty(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function programs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Program::class);
    }

    public function userAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UserDepartmentAssignment::class);
    }
}
