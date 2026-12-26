<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use ImportsStatements;

    private function admin(): User
    {
        return $this->registeredUser()->assignRole(Role::Admin);
    }

    /** A user with one statement in the ledger and one that failed. */
    private function activeUser(): User
    {
        $user = $this->registeredUser();
        $account = $this->sbiAccount($user);
        $import = $this->import($account, $this->aprilRows());
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();
        $this->upload($account, "%PDF-1.4\nbroken")->assertUnprocessable();

        return $user;
    }

    #[TestWith(['users'])]
    public function test_only_active_admins_get_in(string $page): void
    {
        $this->getJson("/api/admin/{$page}")->assertUnauthorized();
        $this->actingAs($this->registeredUser())->getJson("/api/admin/{$page}")->assertForbidden()->assertJsonPath('data', null);

        $admin = $this->admin();
        $this->actingAs($admin)->getJson("/api/admin/{$page}")->assertOk();

        $admin->forceFill(['status' => UserStatus::Suspended])->save();
        $this->getJson("/api/admin/{$page}")->assertUnauthorized();
    }

    public function test_users_are_listed_with_counts_and_nothing_else(): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        $user = $this->activeUser();
        $admin = $this->admin();

        $this->actingAs($admin)->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.is_admin', true)
            ->assertJsonPath('data.0.last_import_at', null)
            // The whole reply for a user, so that a new field can't slip in unnoticed.
            ->assertJsonPath('data.1', [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => 'active',
                'is_admin' => false,
                'joined_at' => '2026-06-15T12:00:00.000000Z',
                'last_login_at' => null,
                'accounts_count' => 1,
                'imports_count' => 1,
                'last_import_at' => '2026-06-15T12:00:00.000000Z',
                'failures_count' => 1,
            ]);
    }

    public function test_users_can_be_searched(): void
    {
        $user = $this->registeredUser();
        $this->actingAs($this->admin());

        $this->getJson('/api/admin/users?'.http_build_query(['search' => $user->email]))->assertJsonPath('data.*.id', [$user->id]);
        $this->getJson('/api/admin/users?search=%25')->assertJsonCount(0, 'data');
    }
}
