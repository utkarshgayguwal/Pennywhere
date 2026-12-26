<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Merchants\MergeMerchantRequest;
use App\Http\Requests\Merchants\UpdateMerchantRequest;
use App\Http\Resources\Merchants\MerchantResource;
use App\Models\Merchant;
use App\Services\Merchants\MerchantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ownership of {merchant} is checked by the "can:manage" middleware in routes/api.php.
 */
class MerchantController extends Controller
{
    public function __construct(private readonly MerchantService $merchants) {}

    public function index(Request $request): JsonResponse
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;

        return $this->paginated($this->merchants->listFor($request->user(), $search), MerchantResource::class);
    }

    public function update(UpdateMerchantRequest $request, Merchant $merchant): JsonResponse
    {
        return $this->success(new MerchantResource($this->merchants->update($merchant, $request->validated())), 'Saved.');
    }

    public function merge(MergeMerchantRequest $request, Merchant $merchant): JsonResponse
    {
        $into = $request->user()->merchants()->findOrFail($request->integer('into_id'));

        return $this->success(new MerchantResource($this->merchants->merge($merchant, $into)), 'Merged.');
    }
}
