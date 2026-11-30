<?php

namespace App\Events\Payments;

use App\Models\PaymentTransaction;
use Illuminate\Foundation\Events\Dispatchable;

class RefundCompleted
{
    use Dispatchable;

    public function __construct(
        public PaymentTransaction $transaction,
        public int $amountPoisha,
    ) {}
}
