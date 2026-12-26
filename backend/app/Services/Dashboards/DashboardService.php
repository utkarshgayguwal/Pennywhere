<?php

namespace App\Services\Dashboards;

use App\Enums\DateRange;
use App\Enums\WidgetSize;
use App\Enums\WidgetType;
use App\Models\Dashboard;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /** The user's dashboard. The first visit creates it. */
    public function defaultFor(User $user): Dashboard
    {
        return $this->find($user) ?? DB::transaction(function () use ($user): Dashboard {
            // Two first visits at the same moment wait for each other here.
            User::whereKey($user->id)->lockForUpdate()->first();

            return $this->find($user) ?? $this->createStarter($user);
        });
    }

    private function find(User $user): ?Dashboard
    {
        return $user->dashboards()->where('is_default', true)->with('widgets')->first();
    }

    private function createStarter(User $user): Dashboard
    {
        $dashboard = $user->dashboards()->create(['name' => 'My dashboard', 'date_range' => DateRange::Month, 'is_default' => true]);
        $this->replaceWidgets($dashboard, array_map(
            fn (WidgetType $type) => ['type' => $type, 'size' => $type->startingSize()],
            WidgetType::cases(),
        ));

        return $dashboard->load('widgets');
    }

    /** @param list<array{type: WidgetType|string, size: WidgetSize|string}> $widgets in the order they are shown */
    private function replaceWidgets(Dashboard $dashboard, array $widgets): void
    {
        $dashboard->widgets()->delete();
        $dashboard->widgets()->createMany(array_map(
            fn (array $widget, int $position) => [...$widget, 'user_id' => $dashboard->user_id, 'position' => $position],
            $widgets,
            array_keys($widgets),
        ));
    }
}
