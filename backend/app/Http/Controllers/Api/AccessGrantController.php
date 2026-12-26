<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Access\AllowAccessRequest;
use App\Http\Resources\Access\AccessGrantResource;
use App\Models\AccessGrant;
use App\Services\Access\AccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * For the user: who asked to see their money data, their answer, and each time somebody looked. Whose {grant} it is, is
 * checked by the "can:manage" middleware in routes/api.php.
 */
class AccessGrantController extends Controller
{
    public function __construct(private readonly AccessService $access) {}

    public function index(Request $request): JsonResponse
    {
        return $this->paginated($this->access->listFor($request->user()), AccessGrantResource::class, [
            'waiting' => AccessGrant::where('user_id', $request->user()->id)->waiting()->count(),
        ]);
    }

    public function allow(AllowAccessRequest $request, AccessGrant $grant): JsonResponse
    {
        return $this->reply($this->access->allow($grant, $request->scope(), $request->integer('days')), 'Allowed. You can stop it at any time.');
    }

    public function decline(AccessGrant $grant): JsonResponse
    {
        return $this->reply($this->access->decline($grant), 'Declined. Nothing was shared.');
    }

    public function stop(AccessGrant $grant): JsonResponse
    {
        return $this->reply($this->access->stop($grant), 'Stopped.');
    }

    private function reply(AccessGrant $grant, string $message): JsonResponse
    {
        return $this->success(new AccessGrantResource($grant->load('admin')), $message);
    }
}
