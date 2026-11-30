<?php

namespace App\Models;

class GeoDistrict extends UlidModel
{
    protected $table = 'geo_districts';

    protected $fillable = ['division_id', 'name_en', 'name_bn'];
}
