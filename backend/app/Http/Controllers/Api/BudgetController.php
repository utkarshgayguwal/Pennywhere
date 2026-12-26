<?php

namespace App\Http\Controllers\Api;

use App\Enums\BudgetPeriod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Budgets\BudgetMonthRequest;
use App\Http\Requests\Budgets\SaveBudgetRequest;
use App\Models\LedgerAccount;
use App\Services\Budgets\BudgetService;
use Illuminate\Http\JsonResponse;

/**
 * Ownership of {category} is checked by the "can:manage" middleware in routes/api.php.
 */
class BudgetController extends Controller
{
    public function __construct(private readonly BudgetService $budgets) {}

    public function index(BudgetMonthRequest $request): JsonResponse
    {
        return $this->success($this->budgets->show($request->user(), $request->month()));
    }

    public function update(SaveBudgetRequest $request, LedgerAccount $category): JsonResponse
    {
        $this->budgets->set($category, $request->month(), $request->enum('period', BudgetPeriod::class), (string) $request->validated('amount'));

        return $this->success($this->budgets->show($request->user(), $request->month()), 'Budget saved.');
    }

    public function destroy(BudgetMonthRequest $request, LedgerAccount $category): JsonResponse
    {
        $this->budgets->stop($category, $request->month());

        return $this->success($this->budgets->show($request->user(), $request->month()), 'Budget removed.');
    }
}
