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

    public function session(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AdmissionSession::class, 'session_id');
    }

    public function program(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function class(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function applications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionApplication::class, 'circular_id');
    }
}
