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
        if (! $amount->isPositive() || $amount->getScale() > 2) {
            throw new InvalidArgumentException('An entry needs an amount above zero with at most 2 decimals.');
        }

        if ($to->user_id !== $user->id || $from->user_id !== $user->id || $to->is($from)) {
            throw new InvalidArgumentException('An entry needs two different accounts of the same user.');
        }

        return DB::transaction(function () use ($user, $date, $description, $source, $to, $from, $amount): JournalEntry {
            $this->lock->ensureOpen($user->id, [$date]);

            $entry = $user->journalEntries()->create([
                'entry_date' => $date,
                'description' => $description,
                'source' => $source,
            ]);

            $entry->lines()->createMany([
                ['user_id' => $user->id, 'ledger_account_id' => $to->id, 'debit' => (string) $amount, 'credit' => '0.00'],
                ['user_id' => $user->id, 'ledger_account_id' => $from->id, 'debit' => '0.00', 'credit' => (string) $amount],
            ]);

            return $entry;
        });
    }
}
