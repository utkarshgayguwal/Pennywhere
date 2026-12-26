<?php

namespace Tests\Feature\Auth;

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

    public function test_unexpected_errors_hide_their_details(): void
    {
        config(['app.debug' => true]);
        Route::get('/api/boom', fn () => throw new RuntimeException('secret detail'));

        $response = $this->getJson('/api/boom')->assertInternalServerError();
        $this->assertStringNotContainsString('secret detail', $response->getContent());
    }
}
