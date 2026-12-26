<?php

namespace App\Services\Admin;

use App\Enums\ImportStatus;
use App\Models\Bank;
use App\Models\ImportFailure;
use App\Models\StatementImport;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * How the app is doing, over all users together. Counts only: never add amounts here.
 */
class AppHealth
{
    private const int RECENT_DAYS = 30;

    /** Reading a statement takes seconds, so after this the background worker is probably not running. */
    private const int STUCK_MINUTES = 5;

    private const int FAILURES_SHOWN = 20;

    /** @return array<string, mixed> */
    public function summary(): array
    {
        $since = now()->subDays(self::RECENT_DAYS);

        return [
            'recent_days' => self::RECENT_DAYS,
            'users' => [
                'total' => User::count(),
                'new' => User::where('created_at', '>=', $since)->count(),
                'signed_in' => User::where('last_login_at', '>=', $since)->count(),
            ],
            'imports' => [
                'confirmed' => StatementImport::where('status', ImportStatus::Confirmed)->count(),
                'waiting_for_review' => StatementImport::where('status', ImportStatus::Ready)->count(),
                'stuck' => StatementImport::where('status', ImportStatus::Processing)->where('updated_at', '<', now()->subMinutes(self::STUCK_MINUTES))->count(),
                'failed' => ImportFailure::where('created_at', '>=', $since)->count(),
            ],
            'banks' => $this->banks($since),
            'failures' => ImportFailure::with('bank')->latest('id')->limit(self::FAILURES_SHOWN)->get()->map(fn (ImportFailure $failure) => [
                'id' => $failure->id,
                'bank' => $failure->bank->name,
                'reason' => $failure->reason,
                'failed_at' => $failure->created_at,
            ])->all(),
        ];
    }

    /** @return list<array{name: string, confirmed: int, failed: int}> banks somebody has tried, in the recent days */
    private function banks(Carbon $since): array
    {
        $confirmed = StatementImport::query()
            ->join('bank_accounts', 'bank_accounts.id', '=', 'statement_imports.bank_account_id')
            ->where('statement_imports.status', ImportStatus::Confirmed)
            ->where('statement_imports.created_at', '>=', $since)
            ->toBase()
            ->groupBy('bank_accounts.bank_id')
            ->selectRaw('bank_accounts.bank_id, COUNT(*) AS total')
            ->pluck('total', 'bank_id');
        $failed = ImportFailure::where('created_at', '>=', $since)->toBase()->groupBy('bank_id')->selectRaw('bank_id, COUNT(*) AS total')->pluck('total', 'bank_id');

        return Bank::whereKey($confirmed->keys()->merge($failed->keys())->unique())->orderBy('name')->get()->map(fn (Bank $bank) => [
            'name' => $bank->name,
            'confirmed' => (int) ($confirmed[$bank->id] ?? 0),
            'failed' => (int) ($failed[$bank->id] ?? 0),
        ])->all();
    }
}
