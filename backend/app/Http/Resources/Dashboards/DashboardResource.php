<?php

namespace App\Http\Resources\Dashboards;

use App\Models\Dashboard;
use App\Models\DashboardWidget;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Dashboard */
class DashboardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'date_range' => $this->date_range,
            'widgets' => $this->widgets->map(fn (DashboardWidget $widget) => ['type' => $widget->type, 'size' => $widget->size]),
        ];
    }
}
