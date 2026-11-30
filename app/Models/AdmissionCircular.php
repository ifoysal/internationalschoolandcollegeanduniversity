<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class AdmissionCircular extends UlidModel
{
    use SoftDeletes;

    protected $table = 'admission_circulars';

    protected $fillable = ['session_id', 'program_id', 'class_id', 'seats', 'fee_poisha', 'rules_text', 'status'];

    protected function casts(): array
    {
        return ['seats' => 'integer', 'fee_poisha' => 'integer'];
    }
}
