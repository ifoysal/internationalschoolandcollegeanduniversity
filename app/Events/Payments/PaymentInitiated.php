<?php

namespace App\Events\Payments;

use App\Models\PaymentTransaction;
use Illuminate\Foundation\Events\Dispatchable;

class PaymentInitiated
{
    use Dispatchable;

    public function __construct(public PaymentTransaction $transaction) {}
}
