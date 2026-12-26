<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Imports\UpdateImportTransactionRequest;
use App\Http\Resources\Imports\BankTransactionResource;
use App\Models\BankTransaction;
use App\Models\StatementImport;
use App\Services\Imports\StatementImportService;
use Illuminate\Http\JsonResponse;

class ImportTransactionController extends Controller
{
    private const array RELATIONS = ['bankAccount', 'ledgerAccount', 'merchant', 'journalEntry.lines.ledgerAccount'];

    public function __construct(private readonly StatementImportService $imports) {}

    public function index(StatementImport $import): JsonResponse
    {
        $page = $import->transactions()->with(self::RELATIONS)->orderBy('id')->paginate(100);

        return $this->paginated($page, BankTransactionResource::class);
    }

    public function update(UpdateImportTransactionRequest $request, StatementImport $import, BankTransaction $transaction): JsonResponse
    {
        $this->imports->chooseCategory($import, $transaction, $request->integer('category_id'), $request->boolean('remember'));

        return $this->success(new BankTransactionResource($transaction->load(self::RELATIONS)), 'Category saved.');
    }
}
