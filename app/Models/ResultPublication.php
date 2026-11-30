<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResultPublication extends UlidModel
{
    protected $table = 'result_publications';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function exam(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Exam::class); }
    public function approvedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "approved_by"); }
}
