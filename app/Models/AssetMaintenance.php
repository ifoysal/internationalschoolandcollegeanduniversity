<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMaintenance extends UlidModel
{
    protected $table = 'asset_maintenance';

    protected $guarded = [];

    protected $casts = [
        'maintained_on' => 'date',
        'next_due_on' => 'date',
        'cost_poisha' => 'integer',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
