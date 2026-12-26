<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounts\SaveBankAccountRequest;
use App\Http\Resources\Accounts\BankAccountResource;
use App\Models\BankAccount;
use App\Services\Accounts\BankAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ownership of {bankAccount} is checked by the "can:manage" middleware in routes/api.php.
 */
class BankAccountController extends Controller
{
    public function __construct(private readonly BankAccountService $accounts) {}

    public function index(Request $request): JsonResponse
    {
        return $this->success(BankAccountResource::collection($this->accounts->listFor($request->user())));
    }

    public function store(SaveBankAccountRequest $request): JsonResponse
    {
        $account = $this->accounts->create($request->user(), $request->validated());

        return $this->created(new BankAccountResource($account), 'Account added.');
    }

    public function update(SaveBankAccountRequest $request, BankAccount $bankAccount): JsonResponse
    {
        $account = $this->accounts->update($bankAccount, $request->validated());

        return $this->success(new BankAccountResource($account), 'Account saved.');
    }

    public function destroy(BankAccount $bankAccount): Response
    {
        $this->accounts->delete($bankAccount);

        return $this->noContent();
    }
}
