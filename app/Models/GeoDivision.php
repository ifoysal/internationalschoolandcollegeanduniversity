<?php

namespace App\Models;

class GeoDivision extends UlidModel
{
    protected $table = 'geo_divisions';

    protected $fillable = ['code', 'name_en', 'name_bn'];
}
