<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\SaveViewRequest;
use App\Http\Resources\Reports\SavedViewResource;
use App\Models\SavedView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ownership of {view} is checked by the "can:manage" middleware in routes/api.php.
 */
class SavedViewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return $this->success(SavedViewResource::collection($request->user()->savedViews()->orderBy('name')->get()));
    }

    public function store(SaveViewRequest $request): JsonResponse
    {
        return $this->created(new SavedViewResource($request->user()->savedViews()->create($request->validated())), 'Saved.');
    }

    public function destroy(SavedView $view): Response
    {
        $view->delete();

        return $this->noContent();
    }
}
