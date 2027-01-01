<?php

use App\Http\Controllers\Api\AccessGrantController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AiConnectionController;
use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BankAccountController;
use App\Http\Controllers\Api\BankController;
use App\Http\Controllers\Api\BudgetController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DifferentPaymentController;
use App\Http\Controllers\Api\EmailController;
use App\Http\Controllers\Api\EntryController;
use App\Http\Controllers\Api\EntryGroupController;
use App\Http\Controllers\Api\EntryMatchController;
use App\Http\Controllers\Api\ForecastController;
use App\Http\Controllers\Api\GoalController;
use App\Http\Controllers\Api\ImportController;
use App\Http\Controllers\Api\ImportTransactionController;
use App\Http\Controllers\Api\LedgerController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\MerchantController;
use App\Http\Controllers\Api\MonthController;
use App\Http\Controllers\Api\NetWorthController;
use App\Http\Controllers\Api\PasskeyController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PersonController;
use App\Http\Controllers\Api\RecurringController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RuleController;
use App\Http\Controllers\Api\SavedViewController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SplitController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\UpiIdController;
use App\Http\Controllers\Api\UserAccessController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:sign-in')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::post('forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:forgot-password');
Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:reset-password');

// Open to people who are not signed in, because the link is often opened on another device. The signature is the proof.
Route::post('email/confirm/{id}/{hash}', [EmailController::class, 'confirm'])
    ->middleware(['signed:relative', 'throttle:confirm-email'])->name('email.confirm');

Route::middleware('throttle:passkey-sign-in')->group(function () {
    Route::post('login/passkey/options', [PasskeyController::class, 'startSignIn']);
    Route::post('login/passkey', [PasskeyController::class, 'signIn']);
});

// Only the website's cookie, not "auth:sanctum": the token of an AI app must open nothing but routes/ai.php.
Route::middleware(['auth:web', EnsureUserIsActive::class])->group(function () {
    Route::get('user', [AuthController::class, 'user']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::patch('settings', [SettingController::class, 'update']);
    Route::post('email/link', [EmailController::class, 'send'])->middleware('throttle:send-email-link');

    Route::get('passkeys', [PasskeyController::class, 'index']);
    Route::post('passkeys/options', [PasskeyController::class, 'start'])->middleware('throttle:add-passkey');
    Route::post('passkeys', [PasskeyController::class, 'store']);
    Route::middleware('can:manage,passkey')->group(function () {
        Route::patch('passkeys/{passkey}', [PasskeyController::class, 'update']);
        Route::delete('passkeys/{passkey}', [PasskeyController::class, 'destroy']);
    });

    Route::get('ai-connections', [AiConnectionController::class, 'index']);
    Route::post('ai-connections', [AiConnectionController::class, 'store'])->middleware('throttle:connect-ai');
    Route::delete('ai-connections/{id}', [AiConnectionController::class, 'destroy'])->whereNumber('id');

    Route::get('dashboard', [DashboardController::class, 'show']);
    Route::patch('dashboard', [DashboardController::class, 'update']);
    Route::get('dashboard/widgets/{type}', [DashboardController::class, 'widget']);

    Route::middleware('can:use-admin-screen')->prefix('admin')->group(function () {
        Route::get('health', [AdminController::class, 'health']);
        Route::get('users', [AdminController::class, 'users']);
        Route::get('totals', [AdminController::class, 'totals']);
        Route::patch('users/{user}/status', [AdminController::class, 'changeStatus']);
        Route::post('users/{user}/access', [UserAccessController::class, 'store']);
        Route::get('users/{user}/totals', [UserAccessController::class, 'totals']);
        Route::get('users/{user}/transactions', [UserAccessController::class, 'transactions']);
        Route::delete('access/{grant}', [UserAccessController::class, 'destroy'])->can('withdraw', 'grant');
    });

    Route::get('access', [AccessGrantController::class, 'index']);
    Route::middleware('can:manage,grant')->group(function () {
        Route::post('access/{grant}/allow', [AccessGrantController::class, 'allow']);
        Route::post('access/{grant}/decline', [AccessGrantController::class, 'decline']);
        Route::post('access/{grant}/stop', [AccessGrantController::class, 'stop']);
    });

    Route::get('alerts', [AlertController::class, 'index']);
    Route::post('alerts/read', [AlertController::class, 'read']);
    Route::put('alerts/rules/{type}', [AlertController::class, 'updateRule']);

    Route::get('banks', [BankController::class, 'index']);

    Route::get('bank-accounts', [BankAccountController::class, 'index']);
    Route::post('bank-accounts', [BankAccountController::class, 'store']);
    Route::middleware('can:manage,bankAccount')->group(function () {
        Route::patch('bank-accounts/{bankAccount}', [BankAccountController::class, 'update']);
        Route::delete('bank-accounts/{bankAccount}', [BankAccountController::class, 'destroy']);
        Route::get('bank-accounts/{bankAccount}/upi-ids', [UpiIdController::class, 'index']);
        Route::post('bank-accounts/{bankAccount}/upi-ids', [UpiIdController::class, 'store']);
        Route::post('bank-accounts/{bankAccount}/upi-ids/earlier', [UpiIdController::class, 'markEarlier']);
        Route::delete('bank-accounts/{bankAccount}/upi-ids/{upiId}', [UpiIdController::class, 'destroy'])->scopeBindings();
    });

    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('category-choices', [CategoryController::class, 'choices']);
    Route::post('categories', [CategoryController::class, 'store']);
    Route::middleware('can:manage,category')->group(function () {
        Route::patch('categories/{category}', [CategoryController::class, 'update']);
        Route::post('categories/{category}/archive', [CategoryController::class, 'archive']);
        Route::post('categories/{category}/restore', [CategoryController::class, 'restore']);
        Route::post('categories/{category}/merge', [CategoryController::class, 'merge']);
        Route::delete('categories/{category}', [CategoryController::class, 'destroy']);
    });

    Route::get('rules', [RuleController::class, 'index']);
    Route::post('rules/preview', [RuleController::class, 'preview']);
    Route::post('rules', [RuleController::class, 'store']);
    Route::middleware('can:manage,rule')->group(function () {
        Route::patch('rules/{rule}', [RuleController::class, 'update']);
        Route::post('rules/{rule}/move-to-front', [RuleController::class, 'moveToFront']);
        Route::delete('rules/{rule}', [RuleController::class, 'destroy']);
    });

    Route::get('merchants', [MerchantController::class, 'index']);
    Route::middleware('can:manage,merchant')->group(function () {
        Route::patch('merchants/{merchant}', [MerchantController::class, 'update']);
        Route::post('merchants/{merchant}/merge', [MerchantController::class, 'merge']);
    });

    Route::get('recurring', [RecurringController::class, 'index']);
    Route::get('recurring/calendar', [RecurringController::class, 'calendar']);
    Route::post('recurring', [RecurringController::class, 'store']);
    Route::post('recurring/refresh', [RecurringController::class, 'refresh']);
    Route::patch('recurring/{item}', [RecurringController::class, 'update'])->can('manage', 'item');

    Route::get('tags', [TagController::class, 'index']);
    Route::post('transactions/tags', [TagController::class, 'addToMany']);
    Route::middleware('can:manage,tag')->group(function () {
        Route::patch('tags/{tag}', [TagController::class, 'update']);
        Route::delete('tags/{tag}', [TagController::class, 'destroy']);
    });

    Route::get('budgets', [BudgetController::class, 'index']);
    Route::middleware('can:manage,category')->group(function () {
        Route::put('budgets/{category}', [BudgetController::class, 'update']);
        Route::delete('budgets/{category}', [BudgetController::class, 'destroy']);
    });

    Route::get('goals', [GoalController::class, 'index']);
    Route::post('goals', [GoalController::class, 'store']);
    Route::delete('goals/savings/{saving}', [GoalController::class, 'removeSaving'])->can('manage', 'saving');
    Route::middleware('can:manage,goal')->group(function () {
        Route::patch('goals/{goal}', [GoalController::class, 'update']);
        Route::delete('goals/{goal}', [GoalController::class, 'destroy']);
        Route::post('goals/{goal}/savings', [GoalController::class, 'setAside']);
    });

    Route::get('loans', [LoanController::class, 'index']);
    Route::post('loans', [LoanController::class, 'store']);
    Route::middleware('can:manage,loan')->group(function () {
        Route::patch('loans/{loan}', [LoanController::class, 'update']);
        Route::delete('loans/{loan}', [LoanController::class, 'destroy']);
        Route::post('loans/{loan}/plan', [LoanController::class, 'plan']);
    });

    Route::get('people', [PersonController::class, 'index']);
    Route::post('people', [PersonController::class, 'store']);
    Route::middleware('can:manage,person')->group(function () {
        Route::patch('people/{person}', [PersonController::class, 'update']);
        Route::delete('people/{person}', [PersonController::class, 'destroy']);
    });

    Route::get('forecast', [ForecastController::class, 'show']);
    Route::post('forecast/planned', [ForecastController::class, 'store']);
    Route::middleware('can:manage,planned')->group(function () {
        Route::patch('forecast/planned/{planned}', [ForecastController::class, 'update']);
        Route::delete('forecast/planned/{planned}', [ForecastController::class, 'destroy']);
    });

    Route::get('reports/money-flow', [ReportController::class, 'moneyFlow']);
    Route::get('reports/categories', [ReportController::class, 'categories']);
    Route::get('reports/categories/export', [ReportController::class, 'exportCategories']);

    Route::get('saved-views', [SavedViewController::class, 'index']);
    Route::post('saved-views', [SavedViewController::class, 'store']);
    Route::delete('saved-views/{view}', [SavedViewController::class, 'destroy'])->can('manage', 'view');

    Route::get('net-worth', [NetWorthController::class, 'show']);
    Route::put('net-worth/accounts/{account}', [NetWorthController::class, 'setValue'])->can('manage', 'account');
    Route::delete('net-worth/values/{valuation}', [NetWorthController::class, 'removeValue'])->can('manage', 'valuation');

    Route::get('ledger/trial-balance', [LedgerController::class, 'trialBalance']);
    Route::get('ledger/accounts/{account}', [LedgerController::class, 'account'])->can('manage', 'account');

    Route::get('months', [MonthController::class, 'index']);
    Route::prefix('months/{month}')->where(['month' => '20\d{2}-(0[1-9]|1[0-2])'])->group(function () {
        Route::get('/', [MonthController::class, 'show']);
        Route::post('close', [MonthController::class, 'close']);
        Route::post('reopen', [MonthController::class, 'reopen']);
    });

    Route::get('transactions/export', [TransactionController::class, 'export']);
    Route::get('transactions', [TransactionController::class, 'index']);
    Route::patch('transactions', [TransactionController::class, 'updateMany']);
    Route::patch('transactions/{transaction}', [TransactionController::class, 'update'])->can('manage', 'transaction');

    Route::middleware('can:manage,transaction')->group(function () {
        Route::put('transactions/{transaction}/tags', [TagController::class, 'setOnTransaction']);
        Route::put('transactions/{transaction}/split', [SplitController::class, 'update']);
        Route::post('transactions/{transaction}/entries', [EntryGroupController::class, 'store']);
        Route::delete('transactions/{transaction}/entries', [EntryGroupController::class, 'destroy']);
        Route::post('transactions/{transaction}/different', [DifferentPaymentController::class, 'store']);
        Route::delete('transactions/{transaction}/different', [DifferentPaymentController::class, 'destroy']);
        Route::post('transactions/{transaction}/transfer', [TransferController::class, 'store']);
        Route::delete('transactions/{transaction}/transfer', [TransferController::class, 'destroy']);
    });

    Route::post('entries', [EntryController::class, 'store']);
    Route::middleware('can:manage,entry')->group(function () {
        Route::patch('entries/{entry}', [EntryController::class, 'update']);
        Route::delete('entries/{entry}', [EntryController::class, 'destroy']);
        Route::put('entries/{entry}/tags', [TagController::class, 'setOnEntry']);
        Route::post('entries/{entry}/match', [EntryMatchController::class, 'store']);
        Route::get('entries/{entry}/groups', [EntryGroupController::class, 'index']);
        Route::delete('entries/{entry}/match', [EntryMatchController::class, 'destroy']);
    });

    Route::get('imports', [ImportController::class, 'index']);
    Route::post('imports', [ImportController::class, 'store']);
    Route::middleware('can:manage,import')->group(function () {
        Route::get('imports/{import}', [ImportController::class, 'show']);
        Route::post('imports/{import}/confirm', [ImportController::class, 'confirm']);
        Route::delete('imports/{import}', [ImportController::class, 'destroy']);
        Route::get('imports/{import}/transactions', [ImportTransactionController::class, 'index']);
        Route::patch('imports/{import}/transactions/{transaction}', [ImportTransactionController::class, 'update'])->scopeBindings();
    });
});
