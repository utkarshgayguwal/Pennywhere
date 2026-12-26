<?php

namespace App\Services\Transactions;

use App\Enums\AuditAction;
use App\Enums\Direction;
use App\Enums\EntrySource;
use App\Exceptions\ConflictException;
use App\Models\BankAccount;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use App\Services\Ledger\MonthLock;
use App\Services\Ledger\OpeningBalanceService;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

/**
 * Payments the user writes down: cash, or a bank payment whose statement has not come yet.
 */
class ManualEntryService
{
    public const array RELATIONS = ['ownAccount', 'lines.ledgerAccount', 'bankTransactions', 'tags'];

    public function __construct(
        private readonly LedgerService $ledger,
        private readonly OpeningBalanceService $openingBalances,
        private readonly MonthLock $lock,
    ) {}

    /** @param array<string, mixed> $data validated by SaveEntryRequest */
    public function create(User $user, array $data): JournalEntry
    {
        return DB::transaction(function () use ($user, $data): JournalEntry {
            $entry = $this->ledger->move($user, $data['date'], $data['description'], EntrySource::Manual, ...$this->sides($user, $data));
            $entry->update(['own_account_id' => $data['account_id']]);

            $this->settle($entry->own_account_id);
            $this->record(AuditAction::EntryAdded, $entry, [$data['date']]);

            return $entry->load(self::RELATIONS);
        });
    }

    /** @param array<string, mixed> $data validated by SaveEntryRequest */
    public function update(JournalEntry $entry, array $data): JournalEntry
    {
        return DB::transaction(function () use ($entry, $data): JournalEntry {
            $entry = $this->unmatched($entry);
            $dates = [$entry->entry_date, $data['date']];
            $accounts = [$entry->own_account_id, (int) $data['account_id']];

            $this->ledger->rewrite($entry, $data['date'], $data['description'], ...$this->sides($entry->user, $data));
            $entry->update(['own_account_id' => $data['account_id']]);

            $this->settle(...$accounts);
            $this->record(AuditAction::EntryChanged, $entry, $dates);

            return $entry->load(self::RELATIONS);
        });
    }

    public function delete(JournalEntry $entry): void
    {
        DB::transaction(function () use ($entry): void {
            $entry = $this->unmatched($entry);
            $this->lock->ensureOpen($entry->user_id, [$entry->entry_date]);
            $this->record(AuditAction::EntryRemoved, $entry, [$entry->entry_date]);
            $entry->delete();
            $this->settle($entry->own_account_id);
        });
    }

    private function unmatched(JournalEntry $entry): JournalEntry
    {
        $entry = JournalEntry::with('user')->lockForUpdate()->findOrFail($entry->id);

        if ($entry->bankTransactions()->exists()) {
            throw new ConflictException('This entry belongs to a row of your bank statement. Choose “Not the same payment” first.');
        }

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{to: LedgerAccount, from: LedgerAccount, amount: BigDecimal}
     */
    private function sides(User $user, array $data): array
    {
        $own = $user->ledgerAccounts()->findOrFail($data['account_id']);
        $category = $user->ledgerAccounts()->findOrFail($data['category_id']);
        $isOut = Direction::from($data['direction']) === Direction::Out;

        return [
            'to' => $isOut ? $category : $own,
            'from' => $isOut ? $own : $category,
            'amount' => BigDecimal::of((string) $data['amount'])->toScale(2),
        ];
    }

    /** A bank payment from before the first statement is already part of what the account started with. */
    private function settle(int ...$ledgerAccountIds): void
    {
        BankAccount::with('ledgerAccount', 'user')->whereIn('ledger_account_id', $ledgerAccountIds)->get()
            ->each($this->openingBalances->adjust(...));
    }

    /** @param list<mixed> $dates */
    private function record(AuditAction $action, JournalEntry $entry, array $dates): void
    {
        $this->lock->record($entry->user_id, $dates, $action, $entry, [
            'description' => $entry->description,
            'amount' => $entry->lines()->max('debit'),
        ]);
    }
}
