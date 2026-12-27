<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionService
{
    /** @param array{email: string, password: string} $credentials */
    public function signIn(Request $request, array $credentials, bool $remember): User
    {
        $guard = Auth::guard('web');

        if (! $guard->validate($credentials)) {
            throw ValidationException::withMessages(['email' => 'The email or password is wrong.']);
        }

        /** @var User $user */
        $user = $guard->getLastAttempted();

        if (! $user->isActive()) {
            // Said only to someone who knows the password.
            throw ValidationException::withMessages(['email' => 'This account is suspended. Ask an admin of the app to let you in again.']);
        }

        return $this->start($request, $user, $remember);
    }

    public function start(Request $request, User $user, bool $remember = false): User
    {
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return $user;
    }

    public function signOut(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
