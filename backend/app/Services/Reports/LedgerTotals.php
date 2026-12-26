<?php

namespace App\Services\Reports;

use App\Enums\CategoryKind;
use App\Models\JournalLine;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\Query\Builder;

/**
 * Adds up the ledger. Refunds are already taken off, because they are on the other side of the same account.
 */
class LedgerTotals
{
    public function total(User $user, Period $period, CategoryKind $kind): BigDecimal
    {
        $sums = $this->lines($user, $period, $kind)
            ->selectRaw('SUM(journal_lines.debit) AS debit, SUM(journal_lines.credit) AS credit')
            ->first();

        return $this->net($kind, $sums->debit, $sums->credit);
    }

    private function lines(User $user, Period $period, CategoryKind $kind): Builder
    {
        return JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->where('journal_lines.user_id', $user->id)
            ->where('ledger_accounts.type', $kind->type())
            ->where('ledger_accounts.subtype', $kind->subtype())
            ->whereBetween('journal_entries.entry_date', $period->dates())
            ->toBase();
    }

    /** Spending and investments grow on the debit side, income on the credit side. */
    private function net(CategoryKind $kind, ?string $debit, ?string $credit): BigDecimal
    {
        [$plus, $minus] = $kind === CategoryKind::Income ? [$credit, $debit] : [$debit, $credit];

        return BigDecimal::of($plus ?? '0')->minus($minus ?? '0')->toScale(2);
    }
}
