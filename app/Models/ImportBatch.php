<?php

namespace App\Models;

class ImportBatch extends UlidModel
{
    protected $guarded = [];

    protected $casts = ['errors' => 'array'];
}
