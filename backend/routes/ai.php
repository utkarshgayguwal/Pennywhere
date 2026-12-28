<?php

use App\Mcp\Servers\PennywhereServer;
use Laravel\Mcp\Facades\Mcp;

// For an AI app on this computer. "php artisan app:mcp" starts it for one user.
Mcp::local('pennywhere', PennywhereServer::class);
