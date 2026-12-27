<?php

namespace App\Services\Auth;

use App\Http\Requests\Auth\StorePasskeyRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Http\Requests\PasskeyVerificationRequest;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Support\WebAuthn;

/**
 * Both ways have two steps. The server makes up a random question and keeps it in the session, then the device signs it.
 * Each question works once. The checks themselves are done by laravel/passkeys.
 */
class PasskeyService
{
    public function __construct(private readonly SessionService $sessions) {}

    /** @return array<array-key, mixed> what the browser needs to make a passkey */
    public function startAdding(Request $request): array
    {
        return $this->ask($request, 'registration', app(GenerateRegistrationOptions::class)($request->user()));
    }

    public function add(StorePasskeyRequest $request): Passkey
    {
        return app(StorePasskey::class)(
            $request->user(),
            (string) $request->validated('name'),
            $request->credential(),
            $request->registrationOptions(),
        );
    }

    /** @return array<array-key, mixed> what the browser needs to find a passkey of this website */
    public function startSignIn(Request $request): array
    {
        return $this->ask($request, 'verification', app(GenerateVerificationOptions::class)());
    }

    public function signIn(PasskeyVerificationRequest $request): User
    {
        /** @var User $user */
        $user = app(VerifyPasskey::class)($request->credential(), $request->verificationOptions())->user;
        $this->sessions->ensureActive($user, 'credential');

        return $this->sessions->start($request, $user, $request->remember());
    }

    /**
     * Kept under the name that the requests of the package read it from.
     *
     * @return array<array-key, mixed>
     */
    private function ask(Request $request, string $step, object $options): array
    {
        $request->session()->put("passkey.{$step}_options", WebAuthn::toJson($options));

        return WebAuthn::toBrowserArray($options);
    }
}
