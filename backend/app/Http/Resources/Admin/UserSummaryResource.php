<?php

namespace App\Http\Resources\Admin;

use App\Enums\Role;
use App\Models\AccessGrant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin User */
class UserSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $lastImport = $this->statement_imports_max_created_at;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'status' => $this->status,
            'is_admin' => $this->hasRole(Role::Admin),
            'joined_at' => $this->created_at,
            'last_login_at' => $this->last_login_at,
            'accounts_count' => $this->bank_accounts_count,
            'imports_count' => $this->statement_imports_count,
            'last_import_at' => $lastImport === null ? null : Carbon::parse($lastImport),
            'failures_count' => $this->import_failures_count,
            // What this admin asked of the user, and may see now. Empty for most.
            'access' => $this->accessGrants->map(fn (AccessGrant $grant) => [
                'id' => $grant->id,
                'status' => $grant->status(),
                'scope' => $grant->scope,
                'expires_at' => $grant->expires_at,
            ]),
        ];
    }
}
