<?php

namespace App\Models;

class Invoice extends UlidModel
{
    protected $table = "invoices";

    protected $guarded = [];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
    ];


    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function institution(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Institution::class); }
    public function student(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Student::class); }
    public function enrollment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(StudentEnrollment::class); }
    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(InvoiceItem::class); }
    public function allocations(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(PaymentAllocation::class); }
}
