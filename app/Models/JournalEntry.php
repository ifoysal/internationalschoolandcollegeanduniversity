<?php

namespace App\Models;

class JournalEntry extends UlidModel
{
    protected $table = "journal_entries";

    protected $guarded = [];

    protected $casts = [
        'posted_on' => 'date',
        'posted_at' => 'datetime',
        'total_debit_poisha' => 'integer',
        'total_credit_poisha' => 'integer',
    ];


    public function lines(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(JournalLine::class, "entry_id"); }
    public function financialYear(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(FinancialYear::class); }
    public function postedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "posted_by"); }
}
