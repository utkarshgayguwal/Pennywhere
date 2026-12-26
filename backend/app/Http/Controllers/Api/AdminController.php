<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\UserSummaryResource;
use App\Services\Admin\AppHealth;
use App\Services\Admin\UserDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Only admins reach this: see the "can:use-admin-screen" middleware in routes/api.php. No reply here holds money data.
 */
class AdminController extends Controller
{
    public function health(AppHealth $health): JsonResponse
    {
        return $this->success($health->summary());
    }

    public function users(Request $request, UserDirectory $directory): JsonResponse
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;

        return $this->paginated($directory->list($search), UserSummaryResource::class);
    }
}
