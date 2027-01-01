<?php

namespace App\Notifications\Auth;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * The link that shows that an email address belongs to the user. Like ResetPassword, it leaves out the name.
 */
class ConfirmEmail extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm your email')
            ->view(['mail.link', 'mail.link-text'], [
                'intro' => 'This email address was used to create an account. If it was you, please confirm that the address is yours:',
                'url' => $this->url($user),
                'button' => 'Confirm my email',
                'notes' => [
                    'The link works for 24 hours.',
                    "If it wasn't you, do nothing.",
                ],
            ]);
    }

    /** The page on the website that sends the same path and signature on to the API. */
    public function url(User $user): string
    {
        $path = URL::temporarySignedRoute(
            'email.confirm',
            now()->addMinutes(config('auth.verification.expire')),
            ['id' => $user->id, 'hash' => sha1($user->email)],
            absolute: false,
        );

        return config('app.frontend_url').Str::replaceStart('/api/email/confirm', '/confirm-email', $path);
    }
}
