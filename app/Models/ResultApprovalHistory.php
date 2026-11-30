<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResultApprovalHistory extends UlidModel
{
    protected $table = 'result_approval_histories';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['credits_earned' => 'decimal:1'];
    }
}
