<?php

namespace App\Models;

class SalaryStructure extends UlidModel
{
    protected $table = "salary_structures";

    protected $guarded = [];

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function components(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(SalaryComponent::class, "structure_id")->orderBy("sort_order"); }
    public function assignments(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(EmployeeSalaryAssignment::class, "structure_id"); }
}
