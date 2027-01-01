<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\AccessGrant;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Models\Passkey;
use App\Models\StatementImport;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The app has its own addresses for them in routes/api.php, with its own replies and limits.
        Passkeys::ignoreRoutes();
        Passkeys::usePasskeyModel(Passkey::class);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // Names for the "record" of an audit log. The role tables keep using the class name of User.
        Relation::morphMap([
            'access_grant' => AccessGrant::class,
            'bank_account' => BankAccount::class,
            'bank_transaction' => BankTransaction::class,
            'journal_entry' => JournalEntry::class,
            'ledger_account' => LedgerAccount::class,
            'statement_import' => StatementImport::class,
        ]);

        Route::bind('category', fn (string $id) => LedgerAccount::categories()->findOrFail($id));

        Route::bind('person', fn (string $id) => LedgerAccount::people()->findOrFail($id));

        Gate::define('use-admin-screen', fn (User $user) => $user->hasRole(Role::Admin));

        RateLimiter::for('sign-in', fn (Request $request) => [
            Limit::perMinute(5)->by('email:'.Str::lower((string) $request->string('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by('ip:'.$request->ip()),
        ]);

        // By email alone, so that nobody can fill someone's inbox from many places.
        RateLimiter::for('forgot-password', fn (Request $request) => [
            Limit::perHour(5)->by('email:'.Str::lower((string) $request->string('email'))),
            Limit::perMinute(10)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('reset-password', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('send-email-link', fn (Request $request) => Limit::perHour(5)->by($request->user()->id));

        RateLimiter::for('confirm-email', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        // A passkey can't be guessed, so this only keeps the server from being flooded.
        RateLimiter::for('passkey-sign-in', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        RateLimiter::for('ask-as-ai', fn (Request $request) => Limit::perMinute(60)->by($request->user()->id));

        // It checks the password.
        RateLimiter::for('connect-ai', fn (Request $request) => Limit::perMinute(5)->by($request->user()->id));

        // The first step of adding one checks the password.
        RateLimiter::for('add-passkey', fn (Request $request) => Limit::perMinute(5)->by($request->user()->id));
    }
}
