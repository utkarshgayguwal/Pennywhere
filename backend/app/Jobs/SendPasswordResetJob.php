<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Password;

/**
 * Looks for the account in the background, so that neither the reply nor its speed tells whether the email has one.
 */
class SendPasswordResetJob implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $email) {}

    public function handle(): void
    {
        Password::sendResetLink(['email' => $this->email]);
    }
}
