<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\AccessGrant;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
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

class AppServiceProvider extends ServiceProvider
{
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
    }
}
