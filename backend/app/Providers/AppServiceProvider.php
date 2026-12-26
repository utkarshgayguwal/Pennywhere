<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Route::bind('category', fn (string $id) => LedgerAccount::categories()->findOrFail($id));

        Gate::define('use-admin-screen', fn (User $user) => $user->hasRole(Role::Admin));

        RateLimiter::for('sign-in', fn (Request $request) => [
            Limit::perMinute(5)->by('email:'.Str::lower((string) $request->string('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by('ip:'.$request->ip()),
        ]);
    }
}
