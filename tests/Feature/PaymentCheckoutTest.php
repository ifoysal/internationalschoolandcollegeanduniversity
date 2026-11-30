<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Campus;
use App\Models\Institution;
use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\Student;
use App\Models\User;
use Tests\TestCase;

class PaymentCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function setup_(): array
    {
        $inst = Institution::create(['name_en' => 'X', 'status' => 'active']);
        $campus = Campus::create([
            'institution_id' => $inst->id, 'code' => 'C', 'name_en' => 'C', 'type' => 'mixed', 'status' => 'active',
        ]);
        $this->seed(\Database\Seeders\FinanceSeeder::class);
        PaymentGateway::create(['key' => 'sslcommerz', 'is_active' => true]);
        config(['payment.gateways.sslcommerz' => [
            'driver' => 'sslcommerz', 'label' => 'SSLCommerz', 'mode' => 'sandbox',
            'store_id' => 's', 'store_password' => 'p', 'sandbox_url' => 'https://sandbox.sslcommerz.com',
            'callback_url' => 'http://localhost/payments/callback/sslcommerz',
        ]]);
        $user = User::factory()->create(['institution_id' => $inst->id, 'must_change_password' => false]);
        $student = Student::create(['institution_id' => $inst->id, 'user_id' => $user->id, 'student_no' => 'S1', 'status' => 'active']);
        $invoice = Invoice::create([
            'institution_id' => $inst->id, 'campus_id' => $campus->id, 'invoice_no' => 'INV-1',
            'student_id' => $student->id, 'status' => 'issued',
            'total_poisha' => 50000, 'paid_poisha' => 0, 'balance_poisha' => 50000,
        ]);

        return [$inst, $user, $invoice];
    }

    public function test_owner_can_view_checkout_and_initiate(): void
    {
        [$inst, $user, $invoice] = $this->setup_();
        \Illuminate\Support\Facades\Http::fake([
            'sandbox.sslcommerz.com/gwprocess/*' => \Illuminate\Support\Facades\Http::response([
                'status' => 'SUCCESS', 'sessionkey' => 'K1',
                'GatewayPageURL' => 'https://pay.example.com/K1',
            ]),
        ]);

        $this->actingAs($user)->get("/payments/checkout/{$invoice->id}")->assertOk();
        $this->actingAs($user)->post("/payments/checkout/{$invoice->id}", ['gateway' => 'sslcommerz'])
            ->assertRedirect('https://pay.example.com/K1');

        $this->assertSame('pending', PaymentTransaction::sole()->status);
    }

    public function test_non_owner_cannot_checkout(): void
    {
        [$inst, $user, $invoice] = $this->setup_();
        $other = User::factory()->create(['institution_id' => $inst->id, 'must_change_password' => false]);

        $this->actingAs($other)->get("/payments/checkout/{$invoice->id}")->assertForbidden();
    }

    public function test_paid_invoice_not_payable(): void
    {
        [$inst, $user, $invoice] = $this->setup_();
        $invoice->update(['status' => 'paid', 'balance_poisha' => 0]);

        $this->actingAs($user)->get("/payments/checkout/{$invoice->id}")->assertStatus(422);
    }
}
