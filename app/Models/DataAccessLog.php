<?php

namespace App\Models;

class DataAccessLog extends UlidModel
{
    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['context' => 'array'];
}
