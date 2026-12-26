<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transactions\SplitTransactionRequest;
use App\Http\Resources\Transactions\TransactionResource;
use App\Models\BankTransaction;
use App\Services\Transactions\RecategorizeService;
use App\Services\Transactions\TransactionService;
use Illuminate\Http\JsonResponse;

/**
 * Ownership of {transaction} is checked by the "can:manage" middleware in routes/api.php.
 */
class SplitController extends Controller
{
    public function update(SplitTransactionRequest $request, BankTransaction $transaction, RecategorizeService $categories): JsonResponse
    {
        $categories->split($transaction, $request->parts()->all());

        return $this->success(new TransactionResource($transaction->refresh()->load(TransactionService::RELATIONS)), 'Saved.');
    }
}
