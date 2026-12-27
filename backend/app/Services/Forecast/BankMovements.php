<?php

namespace App\Services\Forecast;

use App\Enums\AccountSubtype;
use App\Enums\EntrySource;
use App\Enums\RecurringStatus;
use App\Models\BankTransaction;
use App\Models\JournalLine;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What came into and left the user's bank accounts, all of them together. Moving money between them is neither.
 */
class BankMovements
{
    public function balance(User $user): BigDecimal
    {
        return BigDecimal::of($this->lines($user)->toBase()->selectRaw('SUM(journal_lines.debit - journal_lines.credit) AS total')->value('total') ?? '0')->toScale(2);
    }

    /** @return array<string, array{in: BigDecimal, out: BigDecimal}> month, such as "2026-04", => sums. Months without any are left out. */
    public function byMonth(User $user): array
    {
        $entries = $this->movements($user)
            ->groupBy('journal_entries.id', 'journal_entries.entry_date')
            ->selectRaw('journal_entries.entry_date AS day, SUM(journal_lines.debit - journal_lines.credit) AS moved');

        return DB::query()->fromSub($entries->toBase(), 'entries')
            ->selectRaw("DATE_FORMAT(day, '%Y-%m') AS month, SUM(GREATEST(moved, 0)) AS came, SUM(GREATEST(-moved, 0)) AS went")
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->mapWithKeys(fn (object $row) => [$row->month => ['in' => BigDecimal::of($row->came)->toScale(2), 'out' => BigDecimal::of($row->went)->toScale(2)]])
            ->all();
    }

    /** @return array<string, BigDecimal> month => what recurring payments took, also those that have stopped since */
    public function recurringByMonth(User $user): array
    {
        return BankTransaction::where('user_id', $user->id)
            ->whereNotNull('journal_entry_id')
            ->whereHas('recurringItem', fn (Builder $item) => $item->whereIn('status', [RecurringStatus::Active, RecurringStatus::Ended]))
            ->toBase()
            ->selectRaw("DATE_FORMAT(transaction_date, '%Y-%m') AS month, SUM(amount) AS total")
            ->groupBy('month')
            ->pluck('total', 'month')
            ->map(fn (string $total) => BigDecimal::of($total)->toScale(2))
            ->all();
    }

    public function firstDay(User $user): ?CarbonImmutable
    {
        return $this->day($this->movements($user)->min('journal_entries.entry_date'));
    }

    /** How far the statements reach. Entries added by hand only count when there are no statements. */
    public function lastDay(User $user): ?CarbonImmutable
    {
        return $this->day(BankTransaction::where('user_id', $user->id)->whereNotNull('journal_entry_id')->toBase()->max('transaction_date')
            ?? $this->movements($user)->max('journal_entries.entry_date'));
    }

    private function day(?string $day): ?CarbonImmutable
    {
        return $day === null ? null : CarbonImmutable::parse($day);
    }

    /** @return Builder<JournalLine> without what the accounts started with */
    private function movements(User $user): Builder
    {
        return $this->lines($user)
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->whereNot('journal_entries.source', EntrySource::OpeningBalance);
    }

    /** @return Builder<JournalLine> */
    private function lines(User $user): Builder
    {
        return JournalLine::query()
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->where('journal_lines.user_id', $user->id)
            ->where('ledger_accounts.subtype', AccountSubtype::Bank);
    }
}
