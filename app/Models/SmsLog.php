<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsLog extends UlidModel
{
    protected $guarded = [];

    protected $casts = ['sent_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(SmsCampaign::class, 'sms_campaign_id');
    }
}
