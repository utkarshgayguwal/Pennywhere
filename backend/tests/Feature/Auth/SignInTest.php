<?php

namespace Tests\Feature\Auth;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class SignInTest extends TestCase
{
    private const array DETAILS = [
        'name' => 'Asha Sample',
        'email' => 'asha@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ];

    public function test_registering_signs_in_and_creates_the_starter_categories(): void
    {
        $this->postJson('/api/register', self::DETAILS)
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.roles', ['user'])
            ->assertJsonMissingPath('data.password');

        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.email', 'asha@example.com');

        $user = User::sole();
        $this->assertNotNull($user->last_login_at);
        $this->assertSame(1, $user->ledgerAccounts()->where('name', 'Uncategorized')->where('is_system', true)->count());
        $this->assertSame(4, $user->ledgerAccounts()->where('is_system', true)->count());
    }

    public function test_nobody_can_register_as_an_admin(): void
    {
        $this->postJson('/api/register', [...self::DETAILS, 'role' => 'admin', 'roles' => ['admin'], 'status' => 'x'])->assertCreated();

        $this->assertFalse(User::sole()->hasRole('admin'));
        $this->assertTrue(User::sole()->isActive());
    }

    public function test_registration_reports_each_wrong_field(): void
    {
        $this->postJson('/api/register', ['email' => 'nope', 'password' => 'short'])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['message', 'errors' => ['name', 'email', 'password']]);
    }

    public function test_sign_in_and_sign_out(): void
    {
        $user = $this->registeredUser();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'correct-horse-battery'])->assertOk();
        $this->assertAuthenticatedAs($user, 'web');

        $this->postJson('/api/logout')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_wrong_password_is_refused_and_then_limited(): void
    {
        $user = $this->registeredUser();
        $attempt = ['email' => $user->email, 'password' => 'wrong'];

        foreach (range(1, 5) as $ignored) {
            $this->postJson('/api/login', $attempt)->assertUnprocessable()->assertJsonStructure(['errors' => ['email']]);
        }

        $this->postJson('/api/login', $attempt)
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonPath('success', false);
        $this->assertGuest('web');
    }

    public function test_a_suspended_user_cannot_sign_in_or_carry_on(): void
    {
        $user = $this->registeredUser();
        $user->forceFill(['status' => UserStatus::Suspended])->save();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'correct-horse-battery'])->assertJsonValidationErrors(['email' => 'suspended']);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-horse-battery'])->assertJsonValidationErrors(['email' => 'wrong']);
        $this->assertGuest('web');

        $this->actingAs($user)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_guests_get_the_standard_reply(): void
    {
        $this->get('/api/user')->assertUnauthorized()->assertExactJson([
            'success' => false, 'message' => 'Please sign in.', 'data' => null, 'errors' => null,
        ]);
        $this->getJson('/api/nothing-here')->assertNotFound()->assertJsonPath('success', false);
        $this->deleteJson('/api/user')->assertStatus(405)->assertJsonPath('success', false);
    }

    public function test_unexpected_errors_hide_their_details(): void
    {
        config(['app.debug' => true]);
        Route::get('/api/boom', fn () => throw new RuntimeException('secret detail'));

        $response = $this->getJson('/api/boom')->assertInternalServerError();
        $this->assertStringNotContainsString('secret detail', $response->getContent());
    }

    public function test_behind_a_web_server_each_visitor_has_their_own_limit(): void
    {
        config(['trustedproxy.proxies' => '*']);
        $wrong = ['email' => 'asha@example.com', 'password' => 'wrong-password'];

        foreach (range(1, 5) as $ignored) {
            $this->withHeader('X-Forwarded-For', '203.0.113.1')->postJson('/api/login', $wrong)->assertUnprocessable();
        }

        $this->withHeader('X-Forwarded-For', '203.0.113.1')->postJson('/api/login', $wrong)->assertTooManyRequests();
        $this->withHeader('X-Forwarded-For', '203.0.113.2')->postJson('/api/login', $wrong)->assertUnprocessable();
    }

    public function test_without_a_web_server_nobody_can_pretend_to_have_another_address(): void
    {
        $wrong = ['email' => 'asha@example.com', 'password' => 'wrong-password'];

        foreach (range(1, 5) as $number) {
            $this->withHeader('X-Forwarded-For', "203.0.113.{$number}")->postJson('/api/login', $wrong)->assertUnprocessable();
        }

        $this->withHeader('X-Forwarded-For', '203.0.113.6')->postJson('/api/login', $wrong)->assertTooManyRequests();
    }
}
