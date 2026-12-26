<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transactions\GroupEntriesRequest;
use App\Http\Resources\Transactions\EntryGroupResource;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Services\Reconciliation\EntryGrouper;
use Illuminate\Http\JsonResponse;

/**
 * Several entries added by hand that are one bank row. The "can:manage" middleware checks whose {entry} and {transaction} it is.
 */
class EntryGroupController extends Controller
{
    public function __construct(private readonly EntryGrouper $grouper) {}

    public function index(JournalEntry $entry): JsonResponse
    {
        return $this->success(EntryGroupResource::collection($this->grouper->choicesFor($entry)));
    }

    public function store(GroupEntriesRequest $request, BankTransaction $transaction): JsonResponse
    {
        $this->grouper->group($transaction, $request->validated('entry_ids'));

        return $this->success(message: 'Saved as one payment.');
    }

    public function destroy(BankTransaction $transaction): JsonResponse
    {
        $this->grouper->ungroup($transaction);

        return $this->success(message: 'Your entries are back.');
    }
}
