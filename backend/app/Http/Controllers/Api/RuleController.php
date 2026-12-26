<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Rules\RuleResource;
use App\Services\Categories\RuleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
}
