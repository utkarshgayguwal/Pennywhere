<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transactions\SaveEntryRequest;
use App\Http\Resources\Transactions\EntryResource;
use App\Models\JournalEntry;
use App\Services\Transactions\ManualEntryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Entries added by hand. The "can:manage" middleware in routes/api.php checks that {entry} is one, and whose it is.
 */
class EntryController extends Controller
{
    public function __construct(private readonly ManualEntryService $entries) {}

    public function store(SaveEntryRequest $request): JsonResponse
    {
        return $this->created(new EntryResource($this->entries->create($request->user(), $request->validated())), 'Saved.');
    }

    public function update(SaveEntryRequest $request, JournalEntry $entry): JsonResponse
    {
        return $this->success(new EntryResource($this->entries->update($entry, $request->validated())), 'Saved.');
    }

    public function destroy(JournalEntry $entry): Response
    {
        $this->entries->delete($entry);

        return $this->noContent();
    }
}
