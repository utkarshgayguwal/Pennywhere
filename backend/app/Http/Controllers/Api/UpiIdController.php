<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounts\SaveUpiIdRequest;
use App\Models\BankAccount;
use App\Models\UpiId;
use App\Services\Accounts\UpiIdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Ownership of {bankAccount} is checked by the "can:manage" middleware in routes/api.php, and {upiId} has to belong to it.
 */
class UpiIdController extends Controller
{
    public function __construct(private readonly UpiIdService $upiIds) {}

    public function index(BankAccount $bankAccount): JsonResponse
    {
        return $this->success($this->upiIds->show($bankAccount));
    }

    public function store(SaveUpiIdRequest $request, BankAccount $bankAccount): JsonResponse
    {
        $this->upiIds->add($bankAccount, $request->validated('upi_id'));

        return $this->created($this->upiIds->show($bankAccount), 'UPI ID saved.');
    }

    public function destroy(BankAccount $bankAccount, UpiId $upiId): Response
    {
        $this->upiIds->remove($upiId);

        return $this->noContent();
    }

    /** Files the payments that were in the ledger before the UPI ID was saved. */
    public function markEarlier(BankAccount $bankAccount): JsonResponse
    {
        return $this->success(['marked' => $this->upiIds->markEarlier($bankAccount)], 'Saved.');
    }
}
