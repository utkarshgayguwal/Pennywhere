<?php

namespace App\Services\Transactions;

use App\Enums\Direction;
use App\Filters\Transactions\TransactionFilter;
use App\Models\BankTransaction;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Bank lines that are in the ledger.
 */
class TransactionService
{
    public const array RELATIONS = ['bankAccount', 'merchant', 'recurringItem', 'journalEntry.lines.ledgerAccount', 'journalEntry.bankTransactions'];

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, BankTransaction>
     */
    public function listFor(User $user, array $filters): LengthAwarePaginator
    {
        $sort = $filters['sort'] ?? '-date';
        $order = str_starts_with($sort, '-') ? 'desc' : 'asc';

        return $this->query($user, $filters)
            ->with(self::RELATIONS)
            ->orderBy(ltrim($sort, '-') === 'amount' ? 'amount' : 'transaction_date', $order)
            ->orderBy('id', $order)
            ->paginate(50);
    }

    /** @param array<string, mixed> $filters */
    public function countFor(User $user, array $filters): int
    {
        return $this->query($user, $filters)->count();
    }

    /**
     * Money in and out over all pages of a list.
     *
     * @param  array<string, mixed>  $filters
     * @return array{money_in: string, money_out: string}
     */
    public function totalsFor(User $user, array $filters): array
    {
        $sums = $this->query($user, $filters)
            ->toBase()
            ->groupBy('direction')
            ->selectRaw('direction, SUM(amount) AS total')
            ->pluck('total', 'direction');
        $total = fn (Direction $direction) => (string) BigDecimal::of($sums[$direction->value] ?? 0)->toScale(2);

        return ['money_in' => $total(Direction::In), 'money_out' => $total(Direction::Out)];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<BankTransaction>
     */
    private function query(User $user, array $filters): Builder
    {
        return (new TransactionFilter($filters))->apply(
            BankTransaction::query()->where('user_id', $user->id)->whereNotNull('journal_entry_id'),
        );
    }
}
