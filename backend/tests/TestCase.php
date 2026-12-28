<?php

namespace Tests;

use App\Models\User;
use App\Services\Auth\RegistrationService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Sanctum starts a cookie session only for requests that come from the web app.
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    /** Tests switch between users without signing out, and Sanctum would take the other password for a changed one. */
    public function actingAs(Authenticatable $user, $guard = null): static
    {
        $this->app['session']->forget('password_hash_web');

        return parent::actingAs($user, $guard);
    }

    protected function registeredUser(): User
    {
        return app(RegistrationService::class)->register([
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'correct-horse-battery',
        ]);
    }
}
