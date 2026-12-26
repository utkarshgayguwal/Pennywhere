<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ledger\TrialBalanceRequest;
use App\Http\Requests\Reports\PeriodRequest;
use App\Http\Resources\Ledger\LedgerEntryResource;
use App\Models\LedgerAccount;
use App\Services\Ledger\GeneralLedger;
use Illuminate\Http\JsonResponse;

/**
 * Ownership of {account} is checked by the "can:manage" middleware in routes/api.php.
 */
class LedgerController extends Controller
{
    public function __construct(private readonly GeneralLedger $ledger) {}

    public function trialBalance(TrialBalanceRequest $request): JsonResponse
    {
        return $this->success($this->ledger->trialBalance($request->user(), $request->validated('date')));
    }

    public function account(PeriodRequest $request, LedgerAccount $account): JsonResponse
    {
        $period = $request->period();

        return $this->paginated($this->ledger->entries($account, $period), LedgerEntryResource::class, [
            'account' => ['id' => $account->id, 'name' => $account->load('parent')->fullName(), 'type' => $account->type],
            ...$this->ledger->summary($account, $period),
        ]);
    }
}
