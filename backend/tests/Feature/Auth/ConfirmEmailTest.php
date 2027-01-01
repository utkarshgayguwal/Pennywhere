<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\Auth\ConfirmEmail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ConfirmEmailTest extends TestCase
{
    public function test_registering_sends_a_link_and_the_link_confirms_the_email(): void
    {
        Notification::fake();

        $this->postJson('/api/register', [
            'name' => 'Asha Sample', 'email' => 'asha@example.com',
            'password' => 'correct-horse-battery', 'password_confirmation' => 'correct-horse-battery',
        ])->assertCreated()->assertJsonPath('data.is_email_confirmed', false);

        $user = User::sole();
        Notification::assertSentToTimes($user, ConfirmEmail::class, 1);

        // Often opened on another device, where nobody is signed in.
        $this->postJson('/api/logout')->assertNoContent();
        $this->postJson($this->apiPath($user))->assertOk();
        $this->assertNotNull($user->refresh()->email_verified_at);
        $this->assertGuest('web');

        $this->postJson($this->apiPath($user))->assertOk();
        $this->actingAs($user)->getJson('/api/user')->assertJsonPath('data.is_email_confirmed', true);
    }

    public function test_changed_and_old_links_are_refused(): void
    {
        $user = $this->registeredUser();
        $other = $this->registeredUser();
        $path = $this->apiPath($user);

        $this->postJson(str_replace("/{$user->id}/", "/{$other->id}/", $path))->assertForbidden();
        $this->postJson(strtok($path, '?'))->assertForbidden();

        $user->forceFill(['email' => 'moved@example.com'])->save();
        $this->postJson($path)->assertForbidden();

        $path = $this->apiPath($user);
        $this->travel(25)->hours();
        $this->postJson($path)->assertForbidden();

        $this->assertNull($user->refresh()->email_verified_at);
        $this->assertNull($other->refresh()->email_verified_at);
    }

    public function test_the_link_can_be_sent_again_a_few_times_an_hour(): void
    {
        Notification::fake();
        $user = $this->registeredUser();

        $this->postJson('/api/email/link')->assertUnauthorized();

        $this->actingAs($user);
        foreach (range(1, 5) as $ignored) {
            $this->postJson('/api/email/link')->assertOk();
        }
        $this->postJson('/api/email/link')->assertTooManyRequests();
        Notification::assertSentToTimes($user, ConfirmEmail::class, 5);
    }

    public function test_a_confirmed_email_gets_no_more_links(): void
    {
        Notification::fake();
        $user = $this->registeredUser();
        $user->markEmailAsVerified();

        $this->actingAs($user)->postJson('/api/email/link')->assertOk();

        Notification::assertNothingSent();
    }

    /** What the page on the website asks the API. */
    private function apiPath(User $user): string
    {
        $url = (new ConfirmEmail)->url($user);
        $this->assertStringStartsWith('http://localhost:5173/confirm-email/', $url);

        return str_replace('http://localhost:5173/confirm-email', '/api/email/confirm', $url);
    }
}
