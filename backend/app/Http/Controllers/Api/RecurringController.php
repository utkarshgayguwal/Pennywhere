<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Recurring\RecurringItemResource;
use App\Models\User;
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

    private function list(User $user): JsonResponse
    {
        $items = $this->recurring->listFor($user);

        return $this->success(RecurringItemResource::collection($items), meta: ['monthly_total' => (string) RecurringService::monthlyTotal($items)]);
    }
}
