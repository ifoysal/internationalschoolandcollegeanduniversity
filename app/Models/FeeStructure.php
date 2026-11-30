<?php

namespace App\Models;

class FeeStructure extends UlidModel
{
    protected $table = "fee_structures";

    protected $guarded = [];


    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function academicYear(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function program(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Program::class); }
    public function class(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(SchoolClass::class, "class_id"); }
    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(FeeStructureItem::class, "structure_id"); }
    public function assignments(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(StudentFeeAssignment::class, "structure_id"); }
}
