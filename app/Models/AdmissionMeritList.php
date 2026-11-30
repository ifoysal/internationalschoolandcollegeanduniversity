<?php

namespace App\Models;

class AdmissionMeritList extends UlidModel
{
    protected $table = 'admission_merit_lists';

    protected $fillable = ['session_id', 'circular_id', 'name', 'status'];

    public function session(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AdmissionSession::class, 'session_id');
    }

    public function circular(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AdmissionCircular::class, 'circular_id');
    }

    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionMeritListItem::class, 'list_id');
    }
}
