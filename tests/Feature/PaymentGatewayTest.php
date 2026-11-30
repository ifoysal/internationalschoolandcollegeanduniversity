<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Institution;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\Student;
use App\Models\StudentProfile;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentService;
use Database\Seeders\FinanceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Pay Inst', 'status' => 'active']);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'P1',
            'name_en' => 'Main', 'type' => 'mixed', 'status' => 'active',
        ]);
        $this->seed(FinanceSeeder::class);

        PaymentGateway::create(['key' => 'sslcommerz', 'is_active' => true]);
        PaymentGateway::create(['key' => 'bkash', 'is_active' => false]);

        config(['payment.gateways.sslcommerz' => [
            'driver' => 'sslcommerz', 'label' => 'SSLCommerz', 'mode' => 'sandbox',
            'store_id' => 'teststore', 'store_password' => 'testpass',
            'sandbox_url' => 'https://sandbox.sslcommerz.com',
            'callback_url' => 'http://localhost/payments/callback/sslcommerz',
        ]]);
        config(['payment.gateways.bkash' => [
            'driver' => 'bkash', 'label' => 'bKash', 'mode' => 'sandbox',
            'app_key' => 'k', 'app_secret' => 's', 'username' => 'u', 'password' => 'p',
            'sandbox_url' => 'https://sandbox.bka.sh',
            'callback_url' => 'http://localhost/payments/callback/bkash',
        ]]);

        $student = Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'S-1', 'status' => 'active',
        ]);
        StudentProfile::create(['student_id' => $student->id, 'name_en' => 'Test Student']);

        $this->invoice = Invoice::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $this->campus->id,
            'invoice_no' => 'INV-001',
            'student_id' => $student->id,
            'status' => 'issued',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'total_poisha' => 120000,
            'paid_poisha' => 0,
            'balance_poisha' => 120000,
        ]);
    }

    private function payments(): PaymentService
    {
        return app(PaymentService::class);
    }

    private function fakeSslCommerzInit(): void
    {
        Http::fake([
            'sandbox.sslcommerz.com/gwprocess/*' => Http::response([
                'status' => 'SUCCESS',
                'sessionkey' => 'SSLC-TEST-KEY',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay/SSLC-TEST-KEY',
            ]),
            'sandbox.sslcommerz.com/validator/*' => Http::response([
                'status' => 'VALID',
                'sessionkey' => 'SSLC-TEST-KEY',
                'tran_id' => '', // filled per-test via closure below
                'amount' => '1200.00',
                'currency' => 'BDT',
            ]),
        ]);
    }

    public function test_sslcommerz_initiate_creates_pending_transaction(): void
    {
        $this->fakeSslCommerzInit();

        $txn = $this->payments()->initiate(
            'sslcommerz', 120000, $this->institution->id,
            payable: $this->invoice, campusId: $this->campus->id,
        );

        $this->assertSame('pending', $txn->status);
        $this->assertSame('SSLC-TEST-KEY', $txn->gateway_payment_id);
        $this->assertSame($this->invoice->id, $txn->payable_id);
        $this->assertSame('https://sandbox.sslcommerz.com/pay/SSLC-TEST-KEY', $txn->payload['redirect_url']);
        Http::assertSentCount(1);
    }

    public function test_callback_verifies_and_settles_invoice(): void
    {
        $this->fakeSslCommerzInit();
        $txn = $this->payments()->initiate('sslcommerz', 120000, $this->institution->id, payable: $this->invoice, campusId: $this->campus->id);

        // Validator returns tran_id = our transaction id (what we sent as tran_id).
        Http::fake([
            'sandbox.sslcommerz.com/validator/*' => Http::response([
                'status' => 'VALID', 'sessionkey' => 'SSLC-TEST-KEY',
                'tran_id' => $txn->id, 'amount' => '1200.00', 'currency' => 'BDT',
            ]),
        ]);

        $this->payments()->handleCallback('sslcommerz', request()->create(
            '/payments/callback/sslcommerz',
            'GET',
            ['val_id' => 'VAL-1', 'tran_id' => $txn->id, 'status' => 'VALID']
        ));

        $txn->refresh();
        $this->assertSame('paid', $txn->status);
        $this->assertNotNull($txn->paid_at);

        // Invoice settled into a real receipt.
        $this->invoice->refresh();
        $this->assertSame('paid', $this->invoice->status);
        $this->assertSame(0, (int) $this->invoice->balance_poisha);
        $payment = Payment::sole();
        $this->assertSame('verified', $payment->status);
        $this->assertSame($txn->id, $payment->provider_txn_id);
        $this->assertSame(120000, (int) $payment->amount_poisha);
        $this->assertSame($payment->id, $txn->fresh()->payment_id);
    }

    public function test_callback_is_idempotent(): void
    {
        $this->fakeSslCommerzInit();
        $txn = $this->payments()->initiate('sslcommerz', 120000, $this->institution->id, payable: $this->invoice, campusId: $this->campus->id);

        Http::fake([
            'sandbox.sslcommerz.com/validator/*' => Http::response([
                'status' => 'VALID', 'sessionkey' => 'SSLC-TEST-KEY',
                'tran_id' => $txn->id, 'amount' => '1200.00', 'currency' => 'BDT',
            ]),
        ]);

        $cb = ['val_id' => 'VAL-1', 'tran_id' => $txn->id];
        $this->payments()->handleCallback('sslcommerz', request()->create('/cb', 'GET', $cb));
        $this->payments()->handleCallback('sslcommerz', request()->create('/cb', 'GET', $cb));

        $this->assertSame(1, Payment::count());
        $this->assertSame('paid', $txn->fresh()->status);
    }

    public function test_amount_mismatch_fails_transaction(): void
    {
        $this->fakeSslCommerzInit();
        $txn = $this->payments()->initiate('sslcommerz', 120000, $this->institution->id, payable: $this->invoice, campusId: $this->campus->id);

        Http::fake([
            'sandbox.sslcommerz.com/validator/*' => Http::response([
                'status' => 'VALID', 'sessionkey' => 'SSLC-TEST-KEY',
                'tran_id' => $txn->id, 'amount' => '1.00', 'currency' => 'BDT',
            ]),
        ]);

        $this->expectException(\App\Services\Payments\Exceptions\InvalidPaymentCallbackException::class);
        try {
            $this->payments()->handleCallback('sslcommerz', request()->create('/cb', 'GET', ['val_id' => 'V', 'tran_id' => $txn->id]));
        } finally {
            $this->assertSame('failed', $txn->fresh()->status);
        }
    }

    public function test_disabled_gateway_cannot_initiate(): void
    {
        $this->expectException(\App\Services\Payments\Exceptions\PaymentInitializationException::class);
        $this->payments()->initiate('bkash', 120000, $this->institution->id, payable: $this->invoice);
    }

    public function test_missing_credentials_fails_cleanly(): void
    {
        PaymentGateway::where('key', 'sslcommerz')->update(['is_active' => true]);
        config(['payment.gateways.sslcommerz.store_id' => null]);

        $this->expectException(\App\Services\Payments\Exceptions\PaymentInitializationException::class);
        $this->payments()->initiate('sslcommerz', 120000, $this->institution->id, payable: $this->invoice);
    }

    public function test_unknown_gateway_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->payments()->initiate('paypal', 120000, $this->institution->id);
    }
}
