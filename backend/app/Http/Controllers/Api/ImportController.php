<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Imports\StoreImportRequest;
use App\Http\Resources\Imports\ImportDetailResource;
use App\Http\Resources\Imports\ImportResource;
use App\Models\StatementImport;
use App\Services\Imports\ImportPostingService;
use App\Services\Imports\StatementImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ownership of {import} is checked by the "can:manage" middleware in routes/api.php.
 */
class ImportController extends Controller
{
    public function __construct(private readonly StatementImportService $imports) {}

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
        return $this->success(new ImportDetailResource($import->load('bankAccount')));
    }

    public function confirm(StatementImport $import, ImportPostingService $posting): JsonResponse
    {
        $import = $posting->confirm($import);

        return $this->success(new ImportDetailResource($import->load('bankAccount')), 'Added to your ledger.');
    }

    public function destroy(StatementImport $import): Response
    {
        $this->imports->discard($import);

        return $this->noContent();
    }
}
