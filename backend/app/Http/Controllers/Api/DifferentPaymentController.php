<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transactions\DifferentPaymentRequest;
use App\Models\BankTransaction;
use App\Services\Reconciliation\DifferentPayments;
use Illuminate\Http\JsonResponse;

/**
 * The answer that entries added by hand are not this bank row. The "can:manage" middleware checks whose {transaction} it is.
 */
class DifferentPaymentController extends Controller
{
    public function __construct(private readonly DifferentPayments $different) {}

    public function store(DifferentPaymentRequest $request, BankTransaction $transaction): JsonResponse
    {
        $this->different->remember($transaction, $request->validated('entry_ids'));

        return $this->success(message: 'Saved as different payments.');
    }

    public function destroy(DifferentPaymentRequest $request, BankTransaction $transaction): JsonResponse
    {
        $this->different->forget($transaction, $request->validated('entry_ids'));

        return $this->success(message: 'The app asks again.');
    }
}
