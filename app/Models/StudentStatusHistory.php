<?php

namespace App\Models;

class StudentStatusHistory extends UlidModel
{
    protected $table = 'student_status_histories';

    protected $fillable = ['student_id', 'from_status', 'to_status', 'reason', 'actor_id', 'changed_at'];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    public function actor(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "actor_id");
    }
}
