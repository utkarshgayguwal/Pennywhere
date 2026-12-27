<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailController extends Controller
{
    /** Sends the link again. */
    public function send(Request $request): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $this->success(message: 'Your email is already confirmed.');
        }

        $request->user()->sendEmailVerificationNotification();

        return $this->success(message: 'A link is on its way.');
    }

    /** The hash is of the address the link was sent to, so an old link can't confirm a newer address. */
    public function confirm(int $id, string $hash): JsonResponse
    {
        $user = User::find($id);

        if ($user === null || ! hash_equals(sha1($user->email), $hash)) {
            return $this->forbidden();
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return $this->success(message: 'Your email is confirmed.');
    }
}
