<?php

namespace App\Console\Commands;

use App\Services\Payments\PaymentService;
use Illuminate\Console\Command;

class ExpirePaymentTransactions extends Command
{
    protected $signature = 'payments:expire';

    protected $description = 'Mark stale initiated/pending payment transactions as expired';

    public function handle(PaymentService $payments): int
    {
        $count = $payments->expireStale();
        $this->info("Expired {$count} payment transaction(s).");

        return self::SUCCESS;
    }
}
