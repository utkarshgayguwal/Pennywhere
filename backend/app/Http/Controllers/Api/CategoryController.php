<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Categories\MergeCategoryRequest;
use App\Http\Requests\Categories\StoreCategoryRequest;
use App\Http\Requests\Categories\UpdateCategoryRequest;
use App\Http\Resources\Categories\CategoryChoiceResource;
use App\Http\Resources\Categories\CategoryResource;
use App\Models\LedgerAccount;
use App\Services\Categories\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * {category} is limited to category accounts in AppServiceProvider, and its owner is
 * checked by the "can:manage" middleware in routes/api.php.
 */
class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories) {}

    public function index(Request $request): JsonResponse
    {
        return $this->success(CategoryResource::collection($this->categories->listFor($request->user())));
    }

    /** Everything a transaction can be filed under, including cash, cards and loans. */
    public function choices(Request $request): JsonResponse
    {
        return $this->success(CategoryChoiceResource::collection($this->categories->choicesFor($request->user())));
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->categories->create($request->user(), $request->validated());

        return $this->created(new CategoryResource($category), 'Category added.');
    }

    public function update(UpdateCategoryRequest $request, LedgerAccount $category): JsonResponse
    {
        return $this->success(
            new CategoryResource($this->categories->update($category, $request->validated())),
            'Category saved.',
        );
    }

    public function archive(LedgerAccount $category): JsonResponse
    {
        return $this->success(new CategoryResource($this->categories->archive($category)), 'Category archived.');
    }

    public function restore(LedgerAccount $category): JsonResponse
    {
        return $this->success(new CategoryResource($this->categories->restore($category)), 'Category restored.');
    }

    public function merge(MergeCategoryRequest $request, LedgerAccount $category): JsonResponse
    {
        $into = $request->user()->ledgerAccounts()->findOrFail($request->integer('into_id'));

        return $this->success(new CategoryResource($this->categories->merge($category, $into)), 'Categories merged.');
    }

    public function destroy(LedgerAccount $category): Response
    {
        $this->categories->delete($category);

        return $this->noContent();
    }
}
