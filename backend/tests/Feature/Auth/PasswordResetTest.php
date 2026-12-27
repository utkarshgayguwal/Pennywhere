<?php

namespace Tests\Feature\Auth;

use App\Enums\UserStatus;
use App\Jobs\SendPasswordResetJob;
use App\Models\User;
use App\Notifications\Auth\ResetPassword;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    private const string NEW_PASSWORD = 'new-horse-new-battery';

    public function test_a_link_is_sent_and_changes_the_password_once(): void
    {
        Notification::fake();
        $user = $this->registeredUser();

        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk();

        $token = '';
        Notification::assertSentTo($user, function (ResetPassword $mail) use ($user, &$token): bool {
            $token = $mail->token;

            return str_starts_with($mail->url($user), 'http://localhost:5173/reset-password?token=');
        });

        $this->reset($user, $token)->assertOk();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->refresh()->password));
        $this->assertGuest('web');

        $this->reset($user, $token, 'another-password-again')->assertUnprocessable()->assertJsonStructure(['errors' => ['token']]);
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->refresh()->password));
    }

    public function test_an_unknown_email_gets_the_same_replies(): void
    {
        Notification::fake();
        $user = $this->registeredUser();

        $known = $this->postJson('/api/forgot-password', ['email' => $user->email]);
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com']);
        $this->assertSame($known->json(), $unknown->assertOk()->json());
        Notification::assertCount(1);

        $wrongToken = $this->reset($user, 'wrong')->assertUnprocessable()->json();
        $this->assertSame($wrongToken, $this->reset(new User(['email' => 'nobody@example.com']), 'wrong')->assertUnprocessable()->json());
    }

    public function test_an_old_link_is_refused(): void
    {
        $user = $this->registeredUser();
        $token = Password::createToken($user);

        $this->travel(61)->minutes();

        $this->reset($user, $token)->assertUnprocessable();
        $this->assertTrue(Hash::check('correct-horse-battery', $user->refresh()->password));
    }

    public function test_a_link_only_works_for_its_own_account(): void
    {
        $user = $this->registeredUser();
        $other = $this->registeredUser();
        Password::createToken($other);

        $this->reset($other, Password::createToken($user))->assertUnprocessable();
        $this->assertTrue(Hash::check('correct-horse-battery', $other->refresh()->password));
    }

    public function test_the_new_password_needs_the_same_strength_as_at_registration(): void
    {
        $user = $this->registeredUser();

        $this->reset($user, Password::createToken($user), 'short')->assertUnprocessable()->assertJsonStructure(['errors' => ['password']]);
    }

    public function test_a_reset_signs_the_user_out_everywhere_and_no_one_else(): void
    {
        $user = $this->registeredUser();
        $user->forceFill(['remember_token' => 'old'])->save();
        $other = $this->registeredUser();
        foreach ([$user, $other] as $owner) {
            DB::table('sessions')->insert(['id' => "session-{$owner->id}", 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time()]);
        }

        $this->reset($user, Password::createToken($user))->assertOk();

        $this->assertSame([$other->id], DB::table('sessions')->pluck('user_id')->all());
        $this->assertNotSame('old', $user->refresh()->remember_token);
    }

    public function test_a_reset_also_confirms_the_email(): void
    {
        $user = $this->registeredUser();
        $this->assertNull($user->email_verified_at);

        $this->reset($user, Password::createToken($user))->assertOk();

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_a_suspended_user_stays_out(): void
    {
        $user = $this->registeredUser();
        $user->forceFill(['status' => UserStatus::Suspended])->save();

        $this->reset($user, Password::createToken($user))->assertOk();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => self::NEW_PASSWORD])->assertUnprocessable();
        $this->assertGuest('web');
    }

    public function test_one_email_gets_only_a_few_links_an_hour(): void
    {
        Queue::fake();

        foreach (range(1, 5) as $ignored) {
            $this->postJson('/api/forgot-password', ['email' => 'asha@example.com'])->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
            ->postJson('/api/forgot-password', ['email' => 'Asha@example.com'])->assertTooManyRequests();
        Queue::assertPushedTimes(SendPasswordResetJob::class, 5);
    }

    public function test_the_mail_shows_the_link_without_the_name_and_is_encrypted_in_the_queue(): void
    {
        $user = $this->registeredUser()->forceFill(['name' => 'Win at evil.example']);
        $mail = new ResetPassword('secret-token');

        $html = (string) $mail->toMail($user)->render();

        $this->assertStringContainsString('secret-token', $html);
        $this->assertStringNotContainsString('evil.example', $html);
        $this->assertInstanceOf(ShouldBeEncrypted::class, $mail);
        $this->assertInstanceOf(ShouldBeEncrypted::class, new SendPasswordResetJob($user->email));
    }

    private function reset(User $user, string $token, string $password = self::NEW_PASSWORD): TestResponse
    {
        return $this->postJson('/api/reset-password', [
            'email' => $user->email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password,
        ]);
    }
}
