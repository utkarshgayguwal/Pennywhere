<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\NetWorth\SetValueRequest;
use App\Models\AccountValuation;
use App\Models\LedgerAccount;
use App\Services\NetWorth\NetWorthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ownership of {account} and {valuation} is checked by the "can:manage" middleware in routes/api.php.
 */
class NetWorthController extends Controller
{
    public function __construct(private readonly NetWorthService $netWorth) {}

    public function show(Request $request): JsonResponse
    {
        return $this->success($this->netWorth->show($request->user()));
    }

    public function setValue(SetValueRequest $request, LedgerAccount $account): JsonResponse
    {
        $this->netWorth->setValue($account, $request->validated('date'), (string) $request->validated('amount'));

        return $this->success(message: 'Value saved.');
    }

    public function removeValue(AccountValuation $valuation): Response
    {
        $valuation->delete();

        return $this->noContent();
    }
}
