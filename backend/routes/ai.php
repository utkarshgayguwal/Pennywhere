<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Mcp\Servers\PennywhereServer;
use App\Services\Auth\AiConnectionService;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

// For an AI app on this computer. "php artisan app:mcp" starts it for one user.
Mcp::local('pennywhere', PennywhereServer::class);

// For an AI app that knows a token of the user.
Mcp::web('mcp', PennywhereServer::class)
    ->middleware(['auth:sanctum', EnsureUserIsActive::class, CheckAbilities::class.':'.AiConnectionService::ABILITY, 'throttle:ask-as-ai'])
    ->name('mcp');
