<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Jobs\SendPasswordResetJob;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\JsonResponse;

class PasswordResetController extends Controller
{
    public function store(ForgotPasswordRequest $request): JsonResponse
    {
        SendPasswordResetJob::dispatch($request->validated('email'));

        return $this->success(message: 'If this email has an account, a link is on its way.');
    }

    public function update(ResetPasswordRequest $request, PasswordResetService $passwords): JsonResponse
    {
        $passwords->reset($request->safe(['email', 'token', 'password']));

        return $this->success(message: 'Your password is changed. Sign in with the new one.');
    }
}
