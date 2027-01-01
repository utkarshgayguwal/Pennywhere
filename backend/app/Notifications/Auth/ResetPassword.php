<?php

namespace App\Notifications\Auth;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

/**
 * The link to choose a new password. It leaves out the name, because anyone can register with someone else's
 * email and would get their own text sent there. It is encrypted in the queue because whoever has the link can take the account.
 */
class ResetPassword extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(#[SensitiveParameter] public readonly string $token) {}

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        return (new MailMessage)
            ->subject('Choose a new password')
            ->view(['mail.link', 'mail.link-text'], [
                'intro' => 'Someone asked for a new password for your account. If it was you, choose one here:',
                'url' => $this->url($user),
                'button' => 'Choose a new password',
                'notes' => [
                    'The link works once, for '.config('auth.passwords.users.expire').' minutes.',
                    "If it wasn't you, do nothing. Your password stays as it is.",
                ],
            ]);
    }

    public function url(User $user): string
    {
        return config('app.frontend_url').'/reset-password?'.http_build_query(['token' => $this->token, 'email' => $user->email]);
    }
}
