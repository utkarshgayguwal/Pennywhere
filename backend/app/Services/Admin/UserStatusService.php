<?php

namespace App\Services\Admin;

use App\Enums\AuditAction;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Exceptions\ConflictException;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Access\AccessService;
use Illuminate\Support\Facades\DB;

/**
 * Keeps a user out of the app, or lets them in again. Their data stays as it is.
 */
class UserStatusService
{
    public function __construct(private readonly AccessService $access) {}

    public function change(User $admin, User $user, UserStatus $status): void
    {
        // So that nobody locks out themselves or the people who could undo it.
        if ($user->hasRole(Role::Admin)) {
            throw new ConflictException('An admin can’t be suspended.');
        }

        DB::transaction(function () use ($admin, $user, $status): void {
            $user = User::lockForUpdate()->findOrFail($user->id);

            if ($user->status === $status) {
                return;
            }

            $user->forceFill(['status' => $status])->save();

            if ($status === UserStatus::Suspended) {
                // They can't sign in to stop it themselves.
                $this->access->endAll($user);
            }

            AuditLog::create([
                'user_id' => $user->id,
                'actor_id' => $admin->id,
                'action' => $status === UserStatus::Suspended ? AuditAction::UserSuspended : AuditAction::UserRestored,
                'record_type' => $user->getMorphClass(),
                'record_id' => $user->id,
                'changes' => ['status' => $status],
            ]);
        });
    }
}
