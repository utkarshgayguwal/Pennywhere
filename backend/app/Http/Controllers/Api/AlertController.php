<?php

namespace App\Http\Controllers\Api;

use App\Enums\AlertType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Alerts\ReadAlertsRequest;
use App\Http\Requests\Alerts\SaveAlertRuleRequest;
use App\Services\Alerts\AlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function __construct(private readonly AlertService $alerts) {}

    public function index(Request $request): JsonResponse
    {
        return $this->success(['alerts' => $this->alerts->current($request->user()), 'rules' => $this->alerts->rules($request->user())]);
    }

    public function read(ReadAlertsRequest $request): JsonResponse
    {
        $this->alerts->markRead($request->user(), $request->validated('keys'));

        return $this->success(message: 'Marked as read.');
    }

    public function updateRule(SaveAlertRuleRequest $request, AlertType $type): JsonResponse
    {
        $limit = $request->validated('limit');
        $this->alerts->change($request->user(), $type, $request->boolean('is_active'), $limit === null ? null : (string) $limit);

        return $this->success(message: 'Saved.');
    }
}
