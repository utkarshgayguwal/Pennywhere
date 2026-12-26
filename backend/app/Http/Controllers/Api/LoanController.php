<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Loans\PlanLoanRequest;
use App\Http\Requests\Loans\SaveLoanRequest;
use App\Models\Loan;
use App\Services\Loans\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ownership of {loan} is checked by the "can:manage" middleware in routes/api.php.
 */
class LoanController extends Controller
{
    public function __construct(private readonly LoanService $loans) {}

    public function index(Request $request): JsonResponse
    {
        return $this->success($this->loans->show($request->user()));
    }

    public function store(SaveLoanRequest $request): JsonResponse
    {
        $loan = Loan::create(['user_id' => $request->user()->id, ...$request->validated()]);

        return $this->created(['id' => $loan->id], 'Loan saved.');
    }

    public function update(SaveLoanRequest $request, Loan $loan): JsonResponse
    {
        $loan->update($request->validated());

        return $this->success(message: 'Loan saved.');
    }

    public function destroy(Loan $loan): Response
    {
        $loan->delete();

        return $this->noContent();
    }

    /** What paying extra would change. Nothing is saved. */
    public function plan(PlanLoanRequest $request, Loan $loan): JsonResponse
    {
        return $this->success($this->loans->plan($loan, (string) ($request->validated('extra') ?? '0'), (string) ($request->validated('once') ?? '0')));
    }
}
