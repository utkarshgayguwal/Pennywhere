<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    /**
     * Saves the new password and signs the user out everywhere, which includes AI apps. Passkeys stay.
     *
     * @param  array{email: string, token: string, password: string}  $data
     */
    public function reset(array $data): void
    {
        $status = DB::transaction(fn () => Password::reset($data, function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                // The link reached this inbox, so the address is theirs.
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            DB::table(config('session.table'))->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
        }));

        // The same answer for an unknown email, so that it tells nothing about who has an account.
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['token' => 'This link has expired or was already used. Ask for a new one.']);
        }
    }
}
