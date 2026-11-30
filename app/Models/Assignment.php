<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assignment extends UlidModel
{
    use SoftDeletes;

    protected $table = 'assignments';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'max_marks' => 'decimal:2'];
    }

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function section(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Section::class); }
    public function subject(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Subject::class); }
    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Employee::class); }
    public function submissions(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(AssignmentSubmission::class); }
}
