<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Services\Payments\Exceptions\InvalidPaymentCallbackException;
use App\Services\Payments\Exceptions\InvalidPaymentSignatureException;
use App\Services\Payments\Exceptions\PaymentException;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Public gateway callback endpoint. Handles both GET (SSLCommerz/aamarPay
 * success/fail/cancel redirects) and POST (server-to-server notifications).
 * Never trusts callback params — every payment is re-verified with the
 * gateway before the transaction is marked paid.
 */
class PaymentCallbackController extends Controller
{
    public function __construct(private PaymentManager $payments) {}

    public function handle(Request $request, string $gateway): SymfonyResponse
    {
        if (! in_array($gateway, \App\Services\Payments\PaymentFactory::available(), true)) {
            abort(404);
        }

        try {
            $transaction = $this->payments->handleCallback($gateway, $request);
        } catch (InvalidPaymentSignatureException|InvalidPaymentCallbackException $e) {
            Log::channel('webhook')->warning('payment callback rejected', [
                'gateway' => $gateway,
                'error' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);

            return $this->respond($request, null, 'invalid', 422);
        } catch (PaymentException $e) {
            Log::channel('payment')->error('payment callback error', [
                'gateway' => $gateway,
                'error' => $e->getMessage(),
            ]);

            return $this->respond($request, null, 'error', 502);
        }

        return $this->respond(
            $request,
            $transaction,
            $transaction->status === 'paid' ? 'success' : $transaction->status,
            200
        );
    }

    private function respond(Request $request, ?PaymentTransaction $transaction, string $state, int $status): SymfonyResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status' => $state,
                'transaction_id' => $transaction?->id,
            ], $status);
        }

        if (! $transaction) {
            return response()->view('payment.result', ['state' => $state, 'transaction' => null], $status);
        }

        return redirect()->route('payment.result', ['transaction' => $transaction->id]);
    }
}
