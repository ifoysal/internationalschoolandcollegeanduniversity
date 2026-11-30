<?php

namespace App\Models;

class SecurityEvent extends UlidModel
{
    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['meta' => 'array'];
}
