<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Homework extends UlidModel
{
    protected $table = 'homework';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_on' => 'date'];
    }

    public function section(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Section::class); }
    public function subject(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Subject::class); }
    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Employee::class); }
    public function parentAssignment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Assignment::class, "assignment_id"); }
}
