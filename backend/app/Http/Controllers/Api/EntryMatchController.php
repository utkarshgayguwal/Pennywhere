<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transactions\MatchEntryRequest;
use App\Models\JournalEntry;
use App\Services\Reconciliation\EntryMatcher;
use Illuminate\Http\JsonResponse;

/**
 * Whether an entry added by hand and a bank row are one payment. The "can:manage" middleware checks whose {entry} it is.
 */
class EntryMatchController extends Controller
{
    public function __construct(private readonly EntryMatcher $matcher) {}

    public function store(MatchEntryRequest $request, JournalEntry $entry): JsonResponse
    {
        $this->matcher->match($entry, $request->integer('transaction_id'));

        return $this->success(message: 'Saved as one payment.');
    }

    public function destroy(JournalEntry $entry): JsonResponse
    {
        $this->matcher->unmatch($entry);

        return $this->success(message: 'Saved as two payments.');
    }
}
