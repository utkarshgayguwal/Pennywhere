<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ledger\ReopenMonthRequest;
use App\Http\Resources\Ledger\AuditLogResource;
use App\Models\User;
use App\Services\Ledger\MonthCloseService;
use App\Services\Reports\Period;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Always about the signed-in user's own months. An admin has no way to reach anyone else's.
 */
class MonthController extends Controller
{
    public function __construct(private readonly MonthCloseService $months) {}

    public function index(Request $request): JsonResponse
    {
        return $this->success($this->months->listFor($request->user()));
    }

    public function show(Request $request, string $month): JsonResponse
    {
        return $this->success($this->details($request->user(), Period::month($month)));
    }

    public function close(Request $request, string $month): JsonResponse
    {
        $period = Period::month($month);
        $this->months->close($request->user(), $period);

        return $this->success($this->details($request->user(), $period), "{$period->name()} is closed.");
    }

    public function reopen(ReopenMonthRequest $request, string $month): JsonResponse
    {
        $period = Period::month($month);
        $this->months->reopen($request->user(), $period, $request->validated('reason'));

        return $this->success($this->details($request->user(), $period), "{$period->name()} is open again.");
    }

    /** @return array<string, mixed> */
    private function details(User $user, Period $month): array
    {
        return [...$this->months->show($user, $month), 'history' => AuditLogResource::collection($this->months->historyOf($user, $month))];
    }
}
