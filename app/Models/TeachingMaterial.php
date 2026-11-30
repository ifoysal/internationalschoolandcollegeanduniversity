<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeachingMaterial extends UlidModel
{
    protected $table = 'teaching_materials';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['credits_earned' => 'decimal:1'];
    }
}
