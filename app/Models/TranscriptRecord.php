<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TranscriptRecord extends UlidModel
{
    protected $table = 'transcript_records';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime'];
    }

    public function enrollment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(StudentEnrollment::class); }
    public function issuedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "issued_by"); }
}
