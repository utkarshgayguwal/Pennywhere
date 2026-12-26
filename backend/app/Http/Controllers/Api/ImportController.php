<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Imports\StoreImportRequest;
use App\Http\Resources\Imports\ImportResource;
use App\Services\Imports\StatementImportService;
use Illuminate\Http\JsonResponse;

/**
 * Ownership of {import} is checked by the "can:manage" middleware in routes/api.php.
 */
class ImportController extends Controller
{
    public function __construct(private readonly StatementImportService $imports) {}

    public function store(StoreImportRequest $request): JsonResponse
    {
        $account = $request->user()->bankAccounts()->with('bank')->findOrFail($request->integer('bank_account_id'));
        $import = $this->imports->start($account, $request->file('file'), $request->input('password'));

        return $this->accepted(new ImportResource($import->load('bankAccount')), 'Reading your statement.');
    }
}
