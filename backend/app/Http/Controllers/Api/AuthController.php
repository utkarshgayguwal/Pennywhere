<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\Auth\UserResource;
use App\Services\Auth\RegistrationService;
use App\Services\Auth\SessionService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(private readonly SessionService $sessions) {}

    public function register(RegisterRequest $request, RegistrationService $registration): JsonResponse
    {
        $user = $registration->register($request->safe(['name', 'email', 'password']));
        event(new Registered($user));
        $this->sessions->start($request, $user);

        return $this->created(new UserResource($user), 'Welcome!');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->sessions->signIn($request, $request->safe(['email', 'password']), $request->boolean('remember'));

        return $this->success(new UserResource($user), 'Signed in.');
    }

    public function logout(Request $request): Response
    {
        $this->sessions->signOut($request);

        return $this->noContent();
    }

    public function user(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()));
    }
}
