<?php

namespace App\Http\Resources\Access;

use App\Models\AccessGrant;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * For the user it is about.
 *
 * @mixin AccessGrant
 */
class AccessGrantResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'admin' => $this->admin?->only('name', 'email'),
            'status' => $this->status(),
            'scope' => $this->scope,
            'reason' => $this->reason,
            // Of a request for more: until when this admin can see the totals anyway.
            'sees_totals_until' => $this->whenLoaded('current', fn () => $this->current?->expires_at, null),
            'asked_at' => $this->created_at,
            'granted_at' => $this->granted_at,
            'expires_at' => $this->expires_at,
            'declined_at' => $this->declined_at,
            'stopped_at' => $this->revoked_at,
            'views_count' => $this->whenCounted('views'),
            'views' => $this->whenLoaded('views', fn () => $this->views->map(fn (AuditLog $view) => [
                'id' => $view->id,
                'seen_at' => $view->created_at,
                ...$view->changes,
            ])),
        ];
    }
}
