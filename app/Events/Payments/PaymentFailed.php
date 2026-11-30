<?php

namespace App\Events\Payments;

use App\Models\PaymentTransaction;
use Illuminate\Foundation\Events\Dispatchable;

class PaymentFailed
{
    use Dispatchable;

    public function __construct(
        public PaymentTransaction $transaction,
        public ?string $reason = null,
    ) {}
}
