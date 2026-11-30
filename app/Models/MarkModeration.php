<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarkModeration extends UlidModel
{
    protected $table = 'mark_moderations';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['delta' => 'decimal:2'];
    }

    public function examSubject(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ExamSubject::class); }
    public function moderatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "moderated_by"); }
}
