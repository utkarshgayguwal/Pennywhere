<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Accounts\BankAccountResource;
use App\Models\BankAccount;
use App\Services\Accounts\BankAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
}
