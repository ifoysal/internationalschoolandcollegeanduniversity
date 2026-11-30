<?php

namespace App\Models;

class Section extends UlidModel
{
    protected $table = 'sections';

    protected $fillable = ['class_id', 'academic_year_id', 'name', 'shift_id', 'room_id', 'capacity', 'status'];

    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }
    public function class(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, "class_id");
    }

    public function academicYear(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function shift(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function room(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
