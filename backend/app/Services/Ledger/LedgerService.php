<?php

namespace App\Services\Ledger;

use App\Enums\EntrySource;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LedgerService
{
    public function __construct(private readonly MonthLock $lock) {}

    /**
     * Records money moving from one account to another: debit where it went, credit where it left.
     * Both sides use the same amount, so the entry always balances.
     */
    public function move(
        User $user,
        string $date,
        string $description,
        EntrySource $source,
        LedgerAccount $to,
        LedgerAccount $from,
        BigDecimal $amount,
    ): JournalEntry {
        $this->ensureValid($user->id, $to, $from, $amount);

        return DB::transaction(function () use ($user, $date, $description, $source, $to, $from, $amount): JournalEntry {
            $this->lock->ensureOpen($user->id, [$date]);

            $entry = $user->journalEntries()->create([
                'entry_date' => $date,
                'description' => $description,
                'source' => $source,
            ]);

            $this->addLines($entry, $to, $from, $amount);

            return $entry;
        });
    }

    /** Replaces everything in an entry that the user added by hand. */
    public function rewrite(JournalEntry $entry, string $date, string $description, LedgerAccount $to, LedgerAccount $from, BigDecimal $amount): void
    {
        $this->ensureValid($entry->user_id, $to, $from, $amount);

        DB::transaction(function () use ($entry, $date, $description, $to, $from, $amount): void {
            $this->lock->ensureOpen($entry->user_id, [$entry->entry_date, $date]);
            $entry->update(['entry_date' => $date, 'description' => $description]);
            $entry->lines()->delete();
            $this->addLines($entry, $to, $from, $amount);
        });
    }

    /**
     * Files the side opposite one account under other accounts. That account keeps its amount, and the parts must add up to it.
     *
     * @param  array<int, BigDecimal>  $parts  ledger account id => amount
     */
    public function divide(JournalEntry $entry, int $ownAccountId, array $parts): void
    {
        DB::transaction(function () use ($entry, $ownAccountId, $parts): void {
            $this->lock->ensureOpen($entry->user_id, [$entry->entry_date]);
            $own = $entry->lines()->where('ledger_account_id', $ownAccountId)->lockForUpdate()->sole();
            $isOut = $own->debit === '0.00';
            $sum = BigDecimal::zero();

            foreach ($parts as $amount) {
                $this->ensureAmount($amount);
                $sum = $sum->plus($amount);
            }

            if (! $sum->isEqualTo($own->amount())) {
                throw new InvalidArgumentException('The parts of an entry must add up to its amount.');
            }

            if (isset($parts[$ownAccountId]) || LedgerAccount::where('user_id', $entry->user_id)->whereKey(array_keys($parts))->count() !== count($parts)) {
                throw new InvalidArgumentException('The parts of an entry need other accounts of the same user.');
            }

            $entry->lines()->whereKeyNot($own->id)->delete();
            $entry->lines()->createMany(array_map(fn (int $id, BigDecimal $amount) => [
                'user_id' => $entry->user_id,
                'ledger_account_id' => $id,
                'debit' => $isOut ? (string) $amount : '0.00',
                'credit' => $isOut ? '0.00' : (string) $amount,
            ], array_keys($parts), $parts));
        });
    }

    private function ensureAmount(BigDecimal $amount): void
    {
        if (! $amount->isPositive() || $amount->getScale() > 2) {
            throw new InvalidArgumentException('An entry needs an amount above zero with at most 2 decimals.');
        }
    }

    private function ensureValid(int $userId, LedgerAccount $to, LedgerAccount $from, BigDecimal $amount): void
    {
        $this->ensureAmount($amount);

        if ($to->user_id !== $userId || $from->user_id !== $userId || $to->is($from)) {
            throw new InvalidArgumentException('An entry needs two different accounts of the same user.');
        }
    }

    private function addLines(JournalEntry $entry, LedgerAccount $to, LedgerAccount $from, BigDecimal $amount): void
    {
        $entry->lines()->createMany([
            ['user_id' => $entry->user_id, 'ledger_account_id' => $to->id, 'debit' => (string) $amount, 'credit' => '0.00'],
            ['user_id' => $entry->user_id, 'ledger_account_id' => $from->id, 'debit' => '0.00', 'credit' => (string) $amount],
        ]);
    }
}
