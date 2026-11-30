<?php

namespace App\Events\Payments;

use App\Models\PaymentTransaction;
use Illuminate\Foundation\Events\Dispatchable;

class PaymentCancelled
{
    use Dispatchable;

    public function __construct(public PaymentTransaction $transaction) {}
}
