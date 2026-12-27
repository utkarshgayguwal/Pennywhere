<?php

namespace App\Services\Alerts;

use App\Enums\AlertType;
use App\Models\AlertRule;
use App\Models\ReadAlert;
use App\Models\User;
use Illuminate\Support\Facades\App;

/**
 * What the user should know now. Alerts are worked out each time and not kept, so one that is no longer true, for
 * example after a category was corrected, is gone by itself. Only what was read is remembered.
 */
class AlertService
{
    /** @return list<array{key: string, type: AlertType, is_read: bool, facts: array<string, mixed>}> unread ones first */
    public function current(User $user): array
    {
        $read = ReadAlert::where('user_id', $user->id)->pluck('alert_key')->flip();
        $alerts = [];

        foreach ($this->rules($user) as $rule) {
            if (! $rule['is_active']) {
                continue;
            }

            foreach (App::make($rule['type']->check())->find($user, $rule['limit']) as $key => $facts) {
                $alerts[] = ['key' => $key, 'type' => $rule['type'], 'is_read' => $read->has($key), 'facts' => $facts];
            }
        }

        usort($alerts, fn (array $a, array $b) => $a['is_read'] <=> $b['is_read']);

        return $alerts;
    }

    /** @return list<array{type: AlertType, is_active: bool, limit: ?string}> */
    public function rules(User $user): array
    {
        $changed = AlertRule::where('user_id', $user->id)->get()->keyBy(fn (AlertRule $rule) => $rule->type->value);

        return array_map(fn (AlertType $type) => [
            'type' => $type,
            'is_active' => $changed[$type->value]->is_active ?? true,
            'limit' => $changed[$type->value]->limit_value ?? $type->startingLimit(),
        ], AlertType::cases());
    }

    public function change(User $user, AlertType $type, bool $isActive, ?string $limit): void
    {
        AlertRule::updateOrCreate(['user_id' => $user->id, 'type' => $type], ['is_active' => $isActive, 'limit_value' => $limit]);
    }

    /** @param list<string> $keys */
    public function markRead(User $user, array $keys): void
    {
        $now = now();
        ReadAlert::insertOrIgnore(array_map(fn (string $key) => ['user_id' => $user->id, 'alert_key' => $key, 'read_at' => $now], $keys));
    }
}
