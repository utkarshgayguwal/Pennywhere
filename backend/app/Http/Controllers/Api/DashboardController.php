<?php

namespace App\Http\Controllers\Api;

use App\Enums\WidgetType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboards\ShowWidgetRequest;
use App\Http\Requests\Dashboards\UpdateDashboardRequest;
use App\Http\Resources\Dashboards\DashboardResource;
use App\Services\Dashboards\DashboardService;
use App\Widgets\Widget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboards) {}

    public function show(Request $request): JsonResponse
    {
        return $this->success(new DashboardResource($this->dashboards->defaultFor($request->user())));
    }

    /** What one kind of block shows for a period. */
    public function widget(ShowWidgetRequest $request, WidgetType $type): JsonResponse
    {
        /** @var Widget $widget */
        $widget = app($type->widget());

        return $this->success($widget->data($request->user(), $request->period()));
    }

    public function update(UpdateDashboardRequest $request): JsonResponse
    {
        return $this->success(new DashboardResource($this->dashboards->update($request->user(), $request->validated())), 'Dashboard saved.');
    }
}
