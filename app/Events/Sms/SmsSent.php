<?php

namespace App\Events\Sms;

use App\Models\SmsLog;
use Illuminate\Foundation\Events\Dispatchable;

class SmsSent
{
    use Dispatchable;

    public function __construct(public SmsLog $smsLog) {}
}
