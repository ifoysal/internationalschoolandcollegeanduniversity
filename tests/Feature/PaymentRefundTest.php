<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Institution;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use App\Models\Student;
use App\Models\StudentProfile;
use App\Services\Payments\PaymentService;
use Database\Seeders\FinanceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentRefundTest extends TestCase
{
    use RefreshDatabase;

    public function test_gateway_refund_records_refund_and_reverses_journal(): void
    {
        $inst = Institution::create(['name_en' => 'R', 'status' => 'active']);
        $campus = Campus::create([
            'institution_id' => $inst->id, 'code' => 'R1', 'name_en' => 'R', 'type' => 'mixed', 'status' => 'active',
        ]);
        $this->seed(FinanceSeeder::class);
        PaymentGateway::create(['key' => 'sslcommerz', 'is_active' => true]);
        config(['payment.gateways.sslcommerz' => [
            'driver' => 'sslcommerz', 'label' => 'SSL', 'mode' => 'sandbox',
            'store_id' => 's', 'store_password' => 'p', 'sandbox_url' => 'https://sandbox.sslcommerz.com',
            'callback_url' => 'http://localhost/cb',
        ]]);

        $student = Student::create(['institution_id' => $inst->id, 'student_no' => 'S', 'status' => 'active']);
        StudentProfile::create(['student_id' => $student->id, 'name_en' => 'S']);
        $invoice = Invoice::create([
            'institution_id' => $inst->id, 'campus_id' => $campus->id, 'invoice_no' => 'INV-R',
            'student_id' => $student->id, 'status' => 'issued',
            'total_poisha' => 120000, 'paid_poisha' => 0, 'balance_poisha' => 120000,
        ]);

        $svc = app(PaymentService::class);

        $txn = null;
        Http::fake(function ($request) use (&$txn) {
            $url = $request->url();
            if (str_contains($url, '/gwprocess/')) {
                return Http::response(['status' => 'SUCCESS', 'sessionkey' => 'K', 'GatewayPageURL' => 'https://pay/x']);
            }
            if (str_contains($url, 'merchantrefundvalidationAPI')) {
                return Http::response(['status' => 'SUCCESS', 'refund_ref_id' => 'RF-1']);
            }
            // validator
            return Http::response([
                'status' => 'VALID', 'sessionkey' => 'K',
                'tran_id' => $txn?->id ?? '', 'amount' => '1200.00', 'currency' => 'BDT',
            ]);
        });

        $txn = $svc->initiate('sslcommerz', 120000, $inst->id, payable: $invoice, campusId: $campus->id);
        $svc->handleCallback('sslcommerz', request()->create('/cb', 'GET', ['val_id' => 'V', 'tran_id' => $txn->id]));

        $this->assertSame('paid', $txn->fresh()->status);
        $payment = Payment::sole();
        $this->assertSame('verified', $payment->status);

        $journalsBefore = JournalEntry::count();

        $result = $svc->refund($txn->fresh(), 120000, 'Duplicate charge', null);

        $this->assertTrue($result->success);
        $this->assertSame('refunded', $txn->fresh()->status);

        $refund = Refund::sole();
        $this->assertSame('processed', $refund->status);
        $this->assertSame(120000, (int) $refund->amount_poisha);
        $this->assertSame($payment->id, $refund->payment_id);

        $this->assertSame('reversed', $payment->fresh()->status);
        $this->assertSame($journalsBefore + 1, JournalEntry::count());
    }

    public function test_refund_requires_paid_transaction(): void
    {
        $inst = Institution::create(['name_en' => 'R', 'status' => 'active']);
        $txn = PaymentTransaction::create([
            'institution_id' => $inst->id, 'gateway' => 'bkash',
            'amount_poisha' => 100, 'currency' => 'BDT', 'status' => 'pending',
        ]);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(PaymentService::class)->refund($txn, 100, 'x');
    }
}
