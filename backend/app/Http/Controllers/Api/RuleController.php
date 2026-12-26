<?php

namespace App\Http\Controllers\Api;

use App\Enums\RuleOperator;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rules\PreviewRuleRequest;
use App\Http\Requests\Rules\SaveRuleRequest;
use App\Http\Resources\Rules\RuleResource;
use App\Models\CategorizationRule;
use App\Services\Categories\RuleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ownership of {rule} is checked by the "can:manage" middleware in routes/api.php.
 */
class RuleController extends Controller
{
    public function __construct(private readonly RuleService $rules) {}

    public function index(Request $request): JsonResponse
    {
        return $this->success(RuleResource::collection($this->rules->listFor($request->user())));
    }

    public function preview(PreviewRuleRequest $request): JsonResponse
    {
        return $this->success($this->rules->preview(
            $request->user(), $request->validated('value'), $request->enum('operator', RuleOperator::class),
        ));
    }

    public function store(SaveRuleRequest $request): JsonResponse
    {
        return $this->created(new RuleResource($this->rules->create($request->user(), $request->validated())), 'Rule added.');
    }

    public function update(SaveRuleRequest $request, CategorizationRule $rule): JsonResponse
    {
        return $this->success(new RuleResource($this->rules->update($rule, $request->validated())), 'Rule saved.');
    }

    public function moveToFront(CategorizationRule $rule): JsonResponse
    {
        return $this->success(new RuleResource($this->rules->moveToFront($rule)), 'This rule is now tried first.');
    }

    public function destroy(CategorizationRule $rule): Response
    {
        $this->rules->delete($rule);

        return $this->noContent();
    }
}
