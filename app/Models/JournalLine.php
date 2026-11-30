<?php

namespace App\Models;

class JournalLine extends UlidModel
{
    protected $table = "journal_lines";

    protected $guarded = [];


    public function entry(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(JournalEntry::class, "entry_id"); }
    public function account(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ChartOfAccount::class, "account_id"); }
    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class, "campus_id"); }
}
