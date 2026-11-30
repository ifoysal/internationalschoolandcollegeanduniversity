<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Institution;
use App\Models\PaymentTransaction;
use Tests\TestCase;

class PaymentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_payments_expire_command_marks_stale_transactions(): void
    {
        $inst = Institution::create(['name_en' => 'X', 'status' => 'active']);
        $txn = PaymentTransaction::create([
            'institution_id' => $inst->id, 'gateway' => 'sslcommerz',
            'amount_poisha' => 10000, 'currency' => 'BDT',
            'status' => 'pending', 'expires_at' => now()->subMinute(),
        ]);
        PaymentTransaction::create([
            'institution_id' => $inst->id, 'gateway' => 'sslcommerz',
            'amount_poisha' => 10000, 'currency' => 'BDT',
            'status' => 'pending', 'expires_at' => now()->addHour(),
        ]);

        $this->artisan('payments:expire')->assertSuccessful();

        $this->assertSame('expired', $txn->fresh()->status);
        $this->assertSame(1, PaymentTransaction::where('status', 'pending')->count());
    }

    public function test_second_open_transaction_for_same_payable_is_rejected(): void
    {
        $inst = Institution::create(['name_en' => 'X', 'status' => 'active']);
        PaymentTransaction::create([
            'institution_id' => $inst->id, 'gateway' => 'sslcommerz',
            'payable_type' => $inst->getMorphClass(), 'payable_id' => $inst->id,
            'amount_poisha' => 10000, 'currency' => 'BDT',
            'status' => 'pending', 'expires_at' => now()->addMinutes(30),
        ]);

        $this->expectException(\App\Services\Payments\Exceptions\PaymentInitializationException::class);
        (new \App\Services\Payments\PaymentService)->initiate('sslcommerz', 10000, $inst->id, $inst);
    }

    public function test_successful_payment_queues_payer_sms(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        config(['sms.providers.bulksmsbd' => [
            'driver' => 'bulksmsbd', 'api_key' => 'k', 'sender_id' => 'S',
            'base_url' => 'https://bulksmsbd.test/api',
        ]]);
        config(['sms.default' => 'bulksmsbd']);

        $inst = Institution::create(['name_en' => 'X', 'status' => 'active']);
        $txn = PaymentTransaction::create([
            'institution_id' => $inst->id, 'gateway' => 'bkash',
            'amount_poisha' => 50000, 'currency' => 'BDT',
            'status' => 'paid', 'paid_at' => now(),
            'metadata' => ['customer_phone' => '01712345678'],
        ]);

        (new \App\Listeners\Payments\NotifyPayerOnPayment(app(\App\Services\Sms\SmsService::class)))
            ->handle(new \App\Events\Payments\PaymentSucceeded($txn));

        $this->assertSame('01712345678', \App\Models\SmsLog::sole()->recipient);
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\SendSmsJob::class);
    }
}
