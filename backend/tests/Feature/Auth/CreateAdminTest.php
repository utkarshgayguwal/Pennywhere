<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    public function test_it_creates_an_admin_with_their_own_books(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Name', 'Admin Sample')
            ->expectsQuestion('Password (at least 10 characters)', 'correct-horse-battery')
            ->expectsQuestion('Type the password again', 'correct-horse-battery')
            ->assertSuccessful();

        $admin = User::sole();
        $this->assertTrue($admin->hasAllRoles(['admin', 'user']));
        $this->assertTrue($admin->ledgerAccounts()->exists());
    }

    public function test_it_creates_nothing_when_the_passwords_differ(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Name', 'Admin Sample')
            ->expectsQuestion('Password (at least 10 characters)', 'correct-horse-battery')
            ->expectsQuestion('Type the password again', 'something-else')
            ->assertFailed();

        $this->assertDatabaseEmpty('users');
    }

    public function test_it_promotes_an_existing_user_only_after_a_yes(): void
    {
        $user = $this->registeredUser();
        $question = "{$user->name} already has an account. Make them an admin?";

        $this->artisan('app:create-admin')->expectsQuestion('Email', $user->email)->expectsConfirmation($question, 'no')->assertFailed();
        $this->assertFalse($user->fresh()->hasRole('admin'));

        $this->artisan('app:create-admin')->expectsQuestion('Email', $user->email)->expectsConfirmation($question, 'yes')->assertSuccessful();
        $this->assertTrue($user->fresh()->hasRole('admin'));
    }
}
