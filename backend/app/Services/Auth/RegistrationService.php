<?php

namespace App\Services\Auth;

use App\Enums\Role;
use App\Models\User;
use App\Services\Categories\StarterChartOfAccounts;
use App\Services\Categories\StarterRules;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    public function __construct(
        private readonly StarterChartOfAccounts $starterChart,
        private readonly StarterRules $starterRules,
    ) {}

    /**
     * Creates a user with the "user" role and their own starter accounts and categories.
     *
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create($data);
            $user->assignRole(Role::User);
            $this->starterChart->createFor($user);
            $this->starterRules->createFor($user);

            return $user;
        });
    }
}
