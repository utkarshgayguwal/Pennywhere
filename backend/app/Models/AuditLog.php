<?php

namespace App\Models;

use App\Enums\AuditAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Who changed what, and when. Never put an encrypted value, such as an account number, in "changes".
 */
#[Fillable(['user_id', 'actor_id', 'accounting_period_id', 'action', 'record_type', 'record_id', 'changes'])]
class AuditLog extends Model
{
    public const null UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['action' => AuditAction::class, 'changes' => 'array'];
    }

    /** @return MorphTo<Model, $this> */
    public function record(): MorphTo
    {
        return $this->morphTo();
    }
}
