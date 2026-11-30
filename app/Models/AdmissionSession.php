<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class AdmissionSession extends UlidModel
{
    use SoftDeletes;

    protected $table = 'admission_sessions';

    protected $fillable = ['academic_year_id', 'campus_id', 'name', 'opens_on', 'closes_on', 'status'];

    protected function casts(): array
    {
        return ['opens_on' => 'date', 'closes_on' => 'date'];
    }

    public function academicYear(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function circulars(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionCircular::class, "session_id");
    }

    public function applications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionApplication::class, "session_id");
    }

    public function testSchedules(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionTestSchedule::class, "session_id");
    }

    public function meritLists(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionMeritList::class, "session_id");
    }
}
