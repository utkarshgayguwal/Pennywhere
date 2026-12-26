<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transactions\MarkTransferRequest;
use App\Http\Resources\Transactions\TransactionResource;
use App\Models\BankTransaction;
use App\Services\Transactions\TransactionService;
use App\Services\Transactions\TransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ownership of {transaction} is checked by the "can:manage" middleware in routes/api.php.
 */
class TransferController extends Controller
{
    public function __construct(private readonly TransferService $transfers) {}

    public function store(MarkTransferRequest $request, BankTransaction $transaction): JsonResponse
    {
        $other = $request->user()->bankAccounts()->with('ledgerAccount', 'user')->findOrFail($request->integer('bank_account_id'));
        $this->transfers->mark($transaction->load('bankAccount'), $other);

        return $this->saved($transaction);
    }

    public function destroy(Request $request, BankTransaction $transaction): JsonResponse
    {
        $this->transfers->unmark($transaction);

        return $this->saved($transaction);
    }

    private function saved(BankTransaction $transaction): JsonResponse
    {
        return $this->success(new TransactionResource($transaction->refresh()->load(TransactionService::RELATIONS)), 'Saved.');
    }
}
