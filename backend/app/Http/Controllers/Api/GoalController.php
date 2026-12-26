<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Goals\SaveGoalRequest;
use App\Http\Requests\Goals\SetAsideRequest;
use App\Models\Goal;
use App\Models\GoalSaving;
use App\Services\Goals\GoalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ownership of {goal} and {saving} is checked by the "can:manage" middleware in routes/api.php.
 */
class GoalController extends Controller
{
    public function __construct(private readonly GoalService $goals) {}

    public function index(Request $request): JsonResponse
    {
        return $this->success($this->goals->show($request->user()));
    }

    public function store(SaveGoalRequest $request): JsonResponse
    {
        return $this->created(['id' => $this->goals->create($request->user(), $request->validated())->id], 'Goal saved.');
    }

    public function update(SaveGoalRequest $request, Goal $goal): JsonResponse
    {
        $this->goals->update($goal, $request->validated());

        return $this->success(message: 'Goal saved.');
    }

    public function destroy(Goal $goal): Response
    {
        $goal->delete();

        return $this->noContent();
    }

    public function setAside(SetAsideRequest $request, Goal $goal): JsonResponse
    {
        $this->goals->save($goal, $request->validated('date'), (string) $request->validated('amount'));

        return $this->success(message: 'Saved.');
    }

    public function removeSaving(GoalSaving $saving): Response
    {
        $this->goals->removeSaving($saving);

        return $this->noContent();
    }
}
