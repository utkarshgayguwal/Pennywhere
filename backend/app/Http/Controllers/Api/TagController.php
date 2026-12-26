<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tags\AddTagsRequest;
use App\Http\Requests\Tags\RenameTagRequest;
use App\Http\Requests\Tags\SetTagsRequest;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\Tag;
use App\Services\Tags\TagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ownership of {tag}, {transaction} and {entry} is checked by the "can:manage" middleware in routes/api.php.
 */
class TagController extends Controller
{
    public function __construct(private readonly TagService $tags) {}

    public function index(Request $request): JsonResponse
    {
        return $this->success($this->tags->listFor($request->user()));
    }

    public function update(RenameTagRequest $request, Tag $tag): JsonResponse
    {
        $tag->update($request->validated());

        return $this->success(['id' => $tag->id, 'name' => $tag->name], 'Tag saved.');
    }

    /** The payments stay as they are, without this tag. */
    public function destroy(Tag $tag): Response
    {
        $tag->delete();

        return $this->noContent();
    }

    public function setOnTransaction(SetTagsRequest $request, BankTransaction $transaction): JsonResponse
    {
        $this->tags->setOnTransaction($transaction, $request->validated('tags'));

        return $this->success(message: 'Tags saved.');
    }

    public function setOnEntry(SetTagsRequest $request, JournalEntry $entry): JsonResponse
    {
        $this->tags->setOnEntry($entry, $request->validated('tags'));

        return $this->success(message: 'Tags saved.');
    }

    public function addToMany(AddTagsRequest $request): JsonResponse
    {
        $count = $this->tags->addToMany($request->user(), $request->validated('ids'), $request->validated('tags'));

        return $this->success(['updated' => $count], 'Tags saved.');
    }
}
