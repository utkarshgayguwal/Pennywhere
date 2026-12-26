<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Services\Auth\RegistrationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * The only way to create an admin. An admin keeps the "user" role too, for their own books.
 */
#[Signature('app:create-admin')]
#[Description('Create an admin, or make an existing user an admin')]
class CreateAdmin extends Command
{
    public function handle(RegistrationService $registration): int
    {
        $email = text('Email', required: true, validate: ['email' => 'email|max:255']);
        $user = User::where('email', $email)->first();

        if ($user !== null) {
            if (! confirm("{$user->name} already has an account. Make them an admin?", default: false)) {
                return self::FAILURE;
            }
        } else {
            $name = text('Name', required: true, validate: ['name' => 'max:100']);
            $password = password('Password (at least 10 characters)', required: true, validate: ['password' => ['max:72', Password::min(10)]]);

            if (password('Type the password again', required: true) !== $password) {
                $this->components->error('The passwords do not match. Nothing was created.');

                return self::FAILURE;
            }

            $user = $registration->register(['name' => $name, 'email' => $email, 'password' => $password]);
        }

        $user->assignRole(Role::Admin);
        $this->components->info("{$user->name} is now an admin.");

        return self::SUCCESS;
    }
}
