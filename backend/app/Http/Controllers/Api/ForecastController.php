<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Forecast\SavePlannedAmountRequest;
use App\Http\Requests\Forecast\ShowForecastRequest;
use App\Models\PlannedAmount;
use App\Services\Forecast\ForecastService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Ownership of {planned} is checked by the "can:manage" middleware in routes/api.php.
 */
class ForecastController extends Controller
{
    public function show(ShowForecastRequest $request, ForecastService $forecast): JsonResponse
    {
        return $this->success($forecast->show($request->user(), (int) $request->validated('months')));
    }

    public function store(SavePlannedAmountRequest $request): JsonResponse
    {
        $planned = PlannedAmount::create(['user_id' => $request->user()->id, ...$request->plan()]);

        return $this->created(['id' => $planned->id], 'Plan saved.');
    }

    public function update(SavePlannedAmountRequest $request, PlannedAmount $planned): JsonResponse
    {
        $planned->update($request->plan());

        return $this->success(message: 'Plan saved.');
    }

    public function destroy(PlannedAmount $planned): Response
    {
        $planned->delete();

        return $this->noContent();
    }
}
