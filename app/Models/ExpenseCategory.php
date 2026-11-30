<?php

namespace App\Models;

class ExpenseCategory extends UlidModel
{
    protected $table = "expense_categories";

    protected $guarded = [];

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }

}
