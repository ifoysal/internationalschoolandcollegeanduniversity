<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResultApprovalHistory extends UlidModel
{
    protected $table = 'result_approval_histories';

    protected $guarded = [];


    public function exam(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Exam::class); }
    public function actor(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "actor_id"); }
}
