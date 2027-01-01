<?php

namespace App\Services\Auth;

use App\Models\User;
use Laravel\Sanctum\NewAccessToken;

/**
 * Tokens that let an AI app ask for a user's totals at /mcp. They open nothing else.
 */
class AiConnectionService
{
    public const string ABILITY = 'read-totals';

    private const int DAYS = 90;

    /** The token can be read only from the answer, because the table keeps just its hash. */
    public function connect(User $user, string $name): NewAccessToken
    {
        return $user->createToken($name, [self::ABILITY], now()->addDays(self::DAYS));
    }

    public function disconnect(User $user, int $id): void
    {
        $user->tokens()->findOrFail($id)->delete();
    }
}
