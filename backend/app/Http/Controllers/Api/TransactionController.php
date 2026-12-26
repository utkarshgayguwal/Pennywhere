<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transactions\ListTransactionsRequest;
use App\Http\Requests\Transactions\UpdateManyTransactionsRequest;
use App\Http\Requests\Transactions\UpdateTransactionRequest;
use App\Http\Resources\Transactions\ListedTransactionResource;
use App\Http\Resources\Transactions\TransactionResource;
use App\Models\BankTransaction;
use App\Services\Reports\Csv;
use App\Services\Reports\Period;
use App\Services\Transactions\RecategorizeService;
use App\Services\Transactions\TransactionExport;
use App\Services\Transactions\TransactionService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ownership of {transaction} is checked by the "can:manage" middleware in routes/api.php.
 */
class TransactionController extends Controller
{
    public function __construct(private readonly TransactionService $transactions) {}

    public function index(ListTransactionsRequest $request): JsonResponse
    {
        $filters = $request->validated();

        return $this->paginated(
            $this->transactions->listFor($request->user(), $filters),
            ListedTransactionResource::class,
            $this->transactions->totalsFor($request->user(), $filters),
        );
    }

    /** The same filters as the list, without its pages. */
    public function export(ListTransactionsRequest $request, TransactionExport $export): StreamedResponse
    {
        return Csv::download(
            'transactions-'.Period::today()->toDateString().'.csv',
            TransactionExport::HEADINGS,
            $export->rows($request->user(), $request->validated()),
        );
    }

    public function updateMany(UpdateManyTransactionsRequest $request, RecategorizeService $categories): JsonResponse
    {
        $count = $categories->changeMany($request->user(), $request->validated('ids'), $request->integer('category_id'));

        return $this->success(['updated' => $count], 'Categories saved.');
    }

    public function update(UpdateTransactionRequest $request, BankTransaction $transaction, RecategorizeService $categories): JsonResponse
    {
        $categories->change($transaction, $request->integer('category_id'), $request->boolean('remember'));

        return $this->success(new TransactionResource($transaction->load(TransactionService::RELATIONS)), 'Category saved.');
    }
}
