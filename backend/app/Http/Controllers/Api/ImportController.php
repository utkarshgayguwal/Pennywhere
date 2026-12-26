<?php

namespace App\Http\Controllers\Api;

use App\Enums\ImportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Imports\StoreImportRequest;
use App\Http\Resources\Imports\ImportDetailResource;
use App\Http\Resources\Imports\ImportResource;
use App\Models\StatementImport;
use App\Services\Imports\ImportPostingService;
use App\Services\Imports\StatementImportService;
use App\Services\Reconciliation\EntryGrouper;
use App\Services\Reconciliation\EntryMatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ownership of {import} is checked by the "can:manage" middleware in routes/api.php.
 */
class ImportController extends Controller
{
    public function __construct(private readonly StatementImportService $imports, private readonly EntryMatcher $matcher, private readonly EntryGrouper $grouper) {}

    public function index(Request $request): JsonResponse
    {
        $page = $request->user()->statementImports()->with('bankAccount')->latest('id')->paginate(20);

        return $this->paginated($page, ImportResource::class);
    }

    public function store(StoreImportRequest $request): JsonResponse
    {
        $account = $request->user()->bankAccounts()->with('bank')->findOrFail($request->integer('bank_account_id'));
        $import = $this->imports->start($account, $request->file('file'), $request->input('password'));

        return $this->accepted(new ImportResource($import->load('bankAccount')), 'Reading your statement.');
    }

    public function show(StatementImport $import): JsonResponse
    {
        return $this->success($this->details($import));
    }

    public function confirm(StatementImport $import, ImportPostingService $posting): JsonResponse
    {
        $import = $posting->confirm($import);

        return $this->success($this->details($import), 'Added to your ledger.');
    }

    public function destroy(StatementImport $import): Response
    {
        $this->imports->discard($import);

        return $this->noContent();
    }

    private function details(StatementImport $import): ImportDetailResource
    {
        $import->load('bankAccount');

        $lookAlikes = $import->status === ImportStatus::Confirmed ? [...$this->matcher->idsIn($import), ...$this->grouper->idsIn($import)] : [];

        return new ImportDetailResource($import, count(array_unique($lookAlikes)));
    }
}
