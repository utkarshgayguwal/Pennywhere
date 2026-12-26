<?php

namespace App\Http\Controllers\Api;

use App\Enums\Frequency;
use App\Enums\RecurringKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recurring\StoreRecurringItemRequest;
use App\Http\Requests\Recurring\UpdateRecurringItemRequest;
use App\Http\Requests\Reports\PeriodRequest;
use App\Http\Resources\Recurring\RecurringItemResource;
use App\Models\RecurringItem;
use App\Models\User;
use App\Services\Recurring\RecurringSchedule;
use App\Services\Recurring\RecurringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ownership of {item} is checked by the "can:manage" middleware in routes/api.php.
 */
class RecurringController extends Controller
{
    public function __construct(private readonly RecurringService $recurring) {}

    public function index(Request $request): JsonResponse
    {
        return $this->list($request->user());
    }

    /** Looks again, such as after categories have changed. */
    public function refresh(Request $request): JsonResponse
    {
        $this->recurring->refresh($request->user());

        return $this->list($request->user());
    }

    /** What was paid and what is still due within a period, by date. */
    public function calendar(PeriodRequest $request, RecurringSchedule $schedule): JsonResponse
    {
        return $this->success($schedule->calendar($request->user(), $request->period()));
    }

    /** Starts from a payment the user knows will repeat, even when the app has seen it only once. */
    public function store(StoreRecurringItemRequest $request): JsonResponse
    {
        $payment = $request->user()->bankTransactions()->whereNotNull('journal_entry_id')->findOrFail($request->integer('transaction_id'));
        $item = $this->recurring->startFrom($payment, $request->enum('frequency', Frequency::class), $request->enum('kind', RecurringKind::class));

        return $this->created(new RecurringItemResource($item->load('merchant', 'payments')));
    }

    public function update(UpdateRecurringItemRequest $request, RecurringItem $item): JsonResponse
    {
        $item->update($request->validated());

        return $this->success(new RecurringItemResource($item->load('merchant', 'payments')), 'Saved.');
    }

    private function list(User $user): JsonResponse
    {
        $items = $this->recurring->listFor($user);

        return $this->success(RecurringItemResource::collection($items), meta: ['monthly_total' => (string) RecurringService::monthlyTotal($items)]);
    }
}
