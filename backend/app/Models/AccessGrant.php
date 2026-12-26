<?php

namespace App\Models;

use App\Enums\AccessScope;
use App\Enums\AccessStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * An admin's request to see one user's money data, and what the user answered. Only an active one opens anything:
 * see AccessService::open().
 */
#[Fillable(['user_id', 'admin_id', 'scope', 'reason', 'granted_at', 'expires_at', 'declined_at', 'revoked_at'])]
class AccessGrant extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'scope' => AccessScope::class,
            'granted_at' => 'datetime',
            'expires_at' => 'datetime',
            'declined_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /** @return MorphMany<AuditLog, $this> each time the admin looked, newest first */
    public function views(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'record')->latest('id');
    }

    /** @param Builder<self> $query */
    public function scopeWaiting(Builder $query): void
    {
        $query->whereNull('granted_at')->whereNull('declined_at');
    }

    /** @param Builder<self> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNotNull('granted_at')->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    public function status(): AccessStatus
    {
        return match (true) {
            $this->declined_at !== null => AccessStatus::Declined,
            $this->granted_at === null => AccessStatus::Waiting,
            $this->revoked_at !== null => AccessStatus::Stopped,
            $this->expires_at <= now() => AccessStatus::Expired,
            default => AccessStatus::Active,
        };
    }
}
