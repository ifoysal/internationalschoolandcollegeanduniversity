<?php

namespace App\Models;

class GeoUpazila extends UlidModel
{
    protected $table = 'geo_upazilas';

    protected $fillable = ['district_id', 'name_en', 'name_bn'];
}
