<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Laravel\Passkeys\Passkey as BasePasskey;

/**
 * Lets its owner sign in without a password. Holds only the public half of the key.
 */
#[Hidden(['credential_id', 'credential'])]
class Passkey extends BasePasskey {}
