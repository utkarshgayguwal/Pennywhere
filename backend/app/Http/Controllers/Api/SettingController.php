<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateSettingsRequest;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        foreach ($request->validated() as $key => $value) {
            $request->user()->settings()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return $this->success($request->user()->settings()->pluck('value', 'key'), 'Settings saved.');
    }
}
