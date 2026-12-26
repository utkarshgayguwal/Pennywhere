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

    private function ensureValid(int $userId, LedgerAccount $to, LedgerAccount $from, BigDecimal $amount): void
    {
        if (! $amount->isPositive() || $amount->getScale() > 2) {
            throw new InvalidArgumentException('An entry needs an amount above zero with at most 2 decimals.');
        }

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
