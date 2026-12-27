<?php

namespace Tests\Feature\Auth;

use App\Enums\UserStatus;
use App\Models\Passkey;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PasskeyTest extends TestCase
{
    public function test_a_user_adds_a_passkey_and_signs_in_with_it(): void
    {
        $user = $this->registeredUser();
        $device = $this->addPasskey($user, 'My phone');

        $this->postJson('/api/login/passkey', ['credential' => $device->sign($this->question())])
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->getJson('/api/passkeys')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'My phone')
            ->assertJsonMissingPath('data.0.credential');
        $this->assertNotNull(Passkey::sole()->last_used_at);
    }

    public function test_keep_me_signed_in_works_with_a_passkey(): void
    {
        $device = $this->addPasskey($this->registeredUser());

        $this->postJson('/api/login/passkey', ['credential' => $device->sign($this->question()), 'remember' => true])
            ->assertOk()
            ->assertCookie(Auth::guard('web')->getRecallerName());
    }

    public function test_adding_needs_the_password(): void
    {
        $this->actingAs($this->registeredUser()->fresh());

        foreach (range(1, 5) as $ignored) {
            $this->postJson('/api/passkeys/options', ['password' => 'wrong'])->assertJsonValidationErrors(['password' => 'wrong']);
        }
        $this->postJson('/api/passkeys/options', ['password' => 'correct-horse-battery'])->assertTooManyRequests();

        // Without the first step there is no question that an answer could fit.
        $this->postJson('/api/passkeys', ['name' => 'Phone', 'credential' => (new FakeDevice)->create([
            'user' => ['id' => 'x'], 'rp' => ['id' => 'localhost'], 'challenge' => 'x',
        ])])->assertJsonValidationErrors('credential');
        $this->assertSame(0, Passkey::count());
    }

    public function test_an_answer_works_only_once(): void
    {
        $device = $this->addPasskey($this->registeredUser());
        $answer = $device->sign($this->question());
        $this->postJson('/api/login/passkey', ['credential' => $answer])->assertOk();
        $this->signOut();

        $this->postJson('/api/login/passkey', ['credential' => $answer])->assertJsonValidationErrors('credential');
        $this->question();
        $this->postJson('/api/login/passkey', ['credential' => $answer])->assertJsonValidationErrors('credential');
        $this->assertGuest('web');
    }

    public function test_another_website_or_an_unknown_device_is_refused(): void
    {
        $user = $this->registeredUser();
        $this->actingAs($user->fresh());
        $options = $this->postJson('/api/passkeys/options', ['password' => 'correct-horse-battery'])->assertOk()->json('data');
        $this->postJson('/api/passkeys', ['name' => 'Trap', 'credential' => (new FakeDevice('https://evil.example'))->create($options)])
            ->assertJsonValidationErrors('credential');
        $this->assertSame(0, Passkey::count());
        $this->signOut();

        $this->postJson('/api/login/passkey', ['credential' => (new FakeDevice)->sign($this->question())])->assertJsonValidationErrors('credential');
        $this->postJson('/api/login/passkey', ['credential' => ['id' => 'x']])->assertUnprocessable();
        $this->assertGuest('web');
    }

    public function test_a_suspended_user_cannot_sign_in_with_a_passkey(): void
    {
        $user = $this->registeredUser();
        $device = $this->addPasskey($user);
        $user->forceFill(['status' => UserStatus::Suspended])->save();

        $this->postJson('/api/login/passkey', ['credential' => $device->sign($this->question())])
            ->assertJsonValidationErrors(['credential' => 'suspended']);
        $this->assertGuest('web');
    }

    public function test_the_owner_renames_and_removes_a_passkey(): void
    {
        $user = $this->registeredUser();
        $device = $this->addPasskey($user);
        $id = Passkey::sole()->id;

        $this->actingAs($this->registeredUser()->fresh());
        $this->patchJson("/api/passkeys/$id", ['name' => 'Mine now'])->assertNotFound();
        $this->deleteJson("/api/passkeys/$id")->assertNotFound();
        $this->getJson('/api/passkeys')->assertJsonCount(0, 'data');

        $this->actingAs($user->fresh());
        $this->patchJson("/api/passkeys/$id", ['name' => ''])->assertJsonValidationErrors('name');
        $this->patchJson("/api/passkeys/$id", ['name' => 'Work laptop'])->assertOk()->assertJsonPath('data.name', 'Work laptop');
        $this->deleteJson("/api/passkeys/$id")->assertNoContent();
        $this->signOut();

        $this->postJson('/api/login/passkey', ['credential' => $device->sign($this->question())])->assertJsonValidationErrors('credential');
    }

    public function test_guests_cannot_reach_the_list(): void
    {
        $this->getJson('/api/passkeys')->assertUnauthorized();
        $this->postJson('/api/passkeys/options', ['password' => 'x'])->assertUnauthorized();
        $this->getJson('/user/passkeys/options')->assertNotFound();
    }

    private function addPasskey(User $user, string $name = 'Phone'): FakeDevice
    {
        $device = new FakeDevice;
        $this->actingAs($user->fresh());
        $options = $this->postJson('/api/passkeys/options', ['password' => 'correct-horse-battery'])->assertOk()->json('data');
        $this->postJson('/api/passkeys', ['name' => $name, 'credential' => $device->create($options)])->assertCreated();
        $this->signOut();

        return $device;
    }

    /** @return array<string, mixed> */
    private function question(): array
    {
        return $this->postJson('/api/login/passkey/options')->assertOk()->json('data');
    }

    private function signOut(): void
    {
        $this->postJson('/api/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
    }
}
