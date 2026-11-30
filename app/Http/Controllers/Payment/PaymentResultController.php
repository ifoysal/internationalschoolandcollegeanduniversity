<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentResultController extends Controller
{
    public function show(Request $request, string $transaction): View
    {
        $txn = PaymentTransaction::with('payable')->findOrFail($transaction);

        $user = $request->user();
        $isOwner = $txn->payable instanceof Invoice && $txn->payable->student?->user_id === $user->id;
        abort_unless($isOwner || $user->can('payments.view'), 403);
        abort_unless($txn->institution_id === $user->institution_id, 404);

        return view('payment.result', ['transaction' => $txn, 'state' => $txn->status]);
    }
}
