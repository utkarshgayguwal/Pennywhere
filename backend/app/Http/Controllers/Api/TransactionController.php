<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transactions\ListTransactionsRequest;
use App\Http\Resources\Transactions\TransactionResource;
use App\Services\Transactions\TransactionService;
use Illuminate\Http\JsonResponse;

class TransactionController extends Controller
{
    public function __construct(private readonly TransactionService $transactions) {}

    public function index(ListTransactionsRequest $request): JsonResponse
    {
        $filters = $request->validated();

        return $this->paginated(
            $this->transactions->listFor($request->user(), $filters),
            TransactionResource::class,
            $this->transactions->totalsFor($request->user(), $filters),
        );
    }
}
