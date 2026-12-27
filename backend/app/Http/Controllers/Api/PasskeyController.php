<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RenamePasskeyRequest;
use App\Http\Requests\Auth\StartPasskeyRequest;
use App\Http\Requests\Auth\StorePasskeyRequest;
use App\Http\Resources\Auth\PasskeyResource;
use App\Http\Resources\Auth\UserResource;
use App\Models\Passkey;
use App\Services\Auth\PasskeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Passkeys\Http\Requests\PasskeyVerificationRequest;

/**
 * Ownership of {passkey} is checked by the "can:manage" middleware in routes/api.php.
 */
class PasskeyController extends Controller
{
    public function __construct(private readonly PasskeyService $passkeys) {}

    public function startSignIn(Request $request): JsonResponse
    {
        return $this->success($this->passkeys->startSignIn($request));
    }

    public function signIn(PasskeyVerificationRequest $request): JsonResponse
    {
        return $this->success(new UserResource($this->passkeys->signIn($request)), 'Signed in.');
    }

    public function index(Request $request): JsonResponse
    {
        return $this->success(PasskeyResource::collection($request->user()->passkeys()->latest('id')->get()));
    }

    public function start(StartPasskeyRequest $request): JsonResponse
    {
        return $this->success($this->passkeys->startAdding($request));
    }

    public function store(StorePasskeyRequest $request): JsonResponse
    {
        return $this->created(new PasskeyResource($this->passkeys->add($request)), 'Passkey added.');
    }

    public function update(RenamePasskeyRequest $request, Passkey $passkey): JsonResponse
    {
        $passkey->update($request->validated());

        return $this->success(new PasskeyResource($passkey), 'Passkey renamed.');
    }

    public function destroy(Passkey $passkey): Response
    {
        $passkey->delete();

        return $this->noContent();
    }
}
