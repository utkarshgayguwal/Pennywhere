<?php

namespace App\Services\Access;

use App\Enums\AccessScope;
use App\Enums\AccessStatus;
use App\Enums\AuditAction;
use App\Exceptions\ConflictException;
use App\Models\AccessGrant;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * An admin asks to see a user's money data, the user decides, and every look is written down for that user.
 */
class AccessService
{
    private const int VIEWS_SHOWN = 20;

    /** @return LengthAwarePaginator<int, AccessGrant> open requests first */
    public function listFor(User $user): LengthAwarePaginator
    {
        $grants = AccessGrant::where('user_id', $user->id)
            ->with(['admin', 'views' => fn ($views) => $views->limit(self::VIEWS_SHOWN)])
            ->withCount('views')
            ->orderByRaw('granted_at IS NULL AND declined_at IS NULL DESC')
            ->orderByDesc('id')
            ->paginate(20);
        $active = AccessGrant::where('user_id', $user->id)->active()->orderByDesc('expires_at')->get();

        // Someone who asks for more is not asked about again what they can see already.
        $grants->getCollection()->each(fn (AccessGrant $grant) => $grant->setRelation(
            'current',
            $grant->status() === AccessStatus::Waiting ? $active->firstWhere('admin_id', $grant->admin_id) : null,
        ));

        return $grants;
    }

    public function request(User $admin, User $user, AccessScope $scope, string $reason): AccessGrant
    {
        if ($admin->is($user)) {
            throw new ConflictException('This is your own account.');
        }

        if (! $user->isActive()) {
            throw new ConflictException('This user is suspended, so they can’t answer.');
        }

        return DB::transaction(function () use ($admin, $user, $scope, $reason): AccessGrant {
            // Two quick clicks must not make two requests.
            User::whereKey($user->id)->lockForUpdate()->first();
            $mine = fn () => AccessGrant::where('user_id', $user->id)->where('admin_id', $admin->id);

            if ($mine()->waiting()->exists()) {
                throw new ConflictException('You already asked, and there is no answer yet.');
            }

            if ($mine()->active()->get()->contains(fn (AccessGrant $grant) => $grant->scope->covers($scope))) {
                throw new ConflictException('You already have this access.');
            }

            return AccessGrant::create(['user_id' => $user->id, 'admin_id' => $admin->id, 'scope' => $scope, 'reason' => $reason]);
        });
    }

    public function withdraw(AccessGrant $grant): void
    {
        $this->change($grant, AccessStatus::Waiting, fn (AccessGrant $grant) => $grant->delete());
    }

    /** The user can allow less than what was asked, but not more. */
    public function allow(AccessGrant $grant, AccessScope $scope, int $days): AccessGrant
    {
        return $this->change($grant, AccessStatus::Waiting, function (AccessGrant $grant) use ($scope, $days): void {
            if (! $grant->scope->covers($scope)) {
                throw new ConflictException('The admin asked only for your totals.');
            }

            if (AccessGrant::where('user_id', $grant->user_id)->where('admin_id', $grant->admin_id)->active()->get()->contains(fn (AccessGrant $current) => $current->scope->covers($scope))) {
                throw new ConflictException('They can already see this. Load the page again.');
            }

            $grant->update(['scope' => $scope, 'granted_at' => now(), 'expires_at' => now()->addDays($days)]);
        });
    }

    public function decline(AccessGrant $grant): AccessGrant
    {
        return $this->change($grant, AccessStatus::Waiting, fn (AccessGrant $grant) => $grant->update(['declined_at' => now()]));
    }

    public function stop(AccessGrant $grant): AccessGrant
    {
        return $this->change($grant, AccessStatus::Active, fn (AccessGrant $grant) => $grant->update(['revoked_at' => now()]));
    }

    /** Stops what admins can see of a user, and takes back what they asked for. */
    public function endAll(User $user): void
    {
        AccessGrant::where('user_id', $user->id)->active()->update(['revoked_at' => now()]);
        AccessGrant::where('user_id', $user->id)->waiting()->delete();
    }

    /**
     * The only way to a user's money data for anyone else. Call it before reading any: it refuses without an active
     * permission, and otherwise writes down that the admin looked.
     *
     * @param  array<string, mixed>  $details  what was looked at, for the user to read
     */
    public function open(User $admin, User $user, AccessScope $scope, array $details): AccessGrant
    {
        $grant = AccessGrant::where('user_id', $user->id)
            ->where('admin_id', $admin->id)
            ->active()
            ->orderByDesc('expires_at')
            ->get()
            ->first(fn (AccessGrant $grant) => $grant->scope->covers($scope));

        if ($grant === null) {
            throw new AccessDeniedHttpException;
        }

        AuditLog::create([
            'user_id' => $user->id,
            'actor_id' => $admin->id,
            'action' => AuditAction::AccessUsed,
            'record_type' => $grant->getMorphClass(),
            'record_id' => $grant->id,
            'changes' => ['scope' => $scope, ...$details],
        ]);

        return $grant;
    }

    /** @param callable(AccessGrant): mixed $change */
    private function change(AccessGrant $grant, AccessStatus $expected, callable $change): AccessGrant
    {
        return DB::transaction(function () use ($grant, $expected, $change): AccessGrant {
            $grant = AccessGrant::lockForUpdate()->findOrFail($grant->id);

            if ($grant->status() !== $expected) {
                throw new ConflictException($expected === AccessStatus::Waiting ? 'This request was already answered.' : 'This access has already ended.');
            }

            $change($grant);

            return $grant;
        });
    }
}
