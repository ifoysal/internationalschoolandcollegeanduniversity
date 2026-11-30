<?php

namespace App\Models;

class SystemIntegration extends UlidModel
{
    protected $guarded = [];

    protected $casts = ['settings' => 'array', 'is_active' => 'boolean'];
}
