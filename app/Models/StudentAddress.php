<?php

namespace App\Models;

class StudentAddress extends UlidModel
{
    protected $table = 'student_addresses';

    protected $fillable = ['student_id', 'type', 'division_id', 'district_id', 'upazila_id', 'line'];

    public function division(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(GeoDivision::class, 'division_id');
    }

    public function district(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(GeoDistrict::class, 'district_id');
    }

    public function upazila(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(GeoUpazila::class, 'upazila_id');
    }
}
