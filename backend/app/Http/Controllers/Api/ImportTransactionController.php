<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Imports\BankTransactionResource;
use App\Models\StatementImport;
use Illuminate\Http\JsonResponse;

class ImportTransactionController extends Controller
{
    private const array RELATIONS = ['bankAccount', 'ledgerAccount', 'journalEntry.lines.ledgerAccount'];

    public function index(StatementImport $import): JsonResponse
    {
        $page = $import->transactions()->with(self::RELATIONS)->orderBy('id')->paginate(100);

        return $this->paginated($page, BankTransactionResource::class);
    }
}
