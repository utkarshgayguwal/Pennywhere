<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeUserStatusRequest;
use App\Http\Resources\Admin\UserSummaryResource;
use App\Models\User;
use App\Services\Admin\AllUserTotals;
use App\Services\Admin\AppHealth;
use App\Services\Admin\UserDirectory;
use App\Services\Admin\UserStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Only admins reach this: see the "can:use-admin-screen" middleware in routes/api.php. No reply here holds money data
 * of one person: that is UserAccessController, with the user's permission.
 */
class AdminController extends Controller
{
    public function health(AppHealth $health): JsonResponse
    {
        return $this->success($health->summary());
    }

    /** Spending of all users together, never of a few. */
    public function totals(Request $request, AllUserTotals $totals): JsonResponse
    {
        $months = $request->validate(['months' => ['required', Rule::in([1, 3, 6, 12])]])['months'];

        return $this->success($totals->show((int) $months));
    }

    public function changeStatus(ChangeUserStatusRequest $request, User $user, UserStatusService $statuses): JsonResponse
    {
        $statuses->change($request->user(), $user, $request->status());

        return $this->success(message: 'Saved.');
    }

    public function users(Request $request, UserDirectory $directory): JsonResponse
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;

        return $this->paginated($directory->list($request->user(), $search), UserSummaryResource::class);
    }
}
