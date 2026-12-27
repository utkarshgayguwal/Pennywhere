<?php

namespace App\Services\People;

use App\Enums\AccountSubtype;
use App\Enums\AccountType;
use App\Enums\AuditAction;
use App\Enums\EntrySource;
use App\Enums\SystemAccount;
use App\Exceptions\ConflictException;
use App\Models\BankTransaction;
use App\Models\GroupedEntry;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use App\Services\Ledger\MonthLock;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Who owes what. Each person is an account in the ledger: money lent to them adds to it, and money they give back or lend
 * takes from it. Above zero they owe the user, below zero the user owes them. Neither is spending or income.
 */
class PeopleService
{
    private const string BEFORE = 'Owed before your records';

    public function __construct(private readonly LedgerService $ledger, private readonly MonthLock $lock) {}

    /** @return array{owed_to_you: string, you_owe: string, people: list<array<string, mixed>>} the largest amounts first, settled people last */
    public function show(User $user): array
    {
        $sums = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->whereIn('journal_lines.ledger_account_id', $user->ledgerAccounts()->people()->select('id'))
            ->groupBy('journal_lines.ledger_account_id')
            ->selectRaw('journal_lines.ledger_account_id AS id, SUM(journal_lines.debit - journal_lines.credit) AS balance')
            ->selectRaw('SUM(CASE WHEN journal_entries.source = ? THEN journal_lines.debit - journal_lines.credit ELSE 0 END) AS opening', [EntrySource::OpeningBalance->value])
            ->selectRaw('SUM(journal_entries.source <> ?) AS payments', [EntrySource::OpeningBalance->value])
            ->selectRaw('MAX(CASE WHEN journal_entries.source <> ? THEN journal_entries.entry_date END) AS last_on', [EntrySource::OpeningBalance->value])
            ->toBase()
            ->get()
            ->keyBy('id');
        $owedToYou = $youOwe = BigDecimal::of('0.00');
        $people = [];

        foreach ($user->ledgerAccounts()->people()->get() as $person) {
            $sum = $sums->get($person->id);
            $balance = BigDecimal::of($sum->balance ?? '0')->toScale(2);
            $owedToYou = $balance->isPositive() ? $owedToYou->plus($balance) : $owedToYou;
            $youOwe = $balance->isNegative() ? $youOwe->minus($balance) : $youOwe;

            $people[] = [
                'id' => $person->id,
                'name' => $person->name,
                'balance' => $balance,
                'opening' => (string) BigDecimal::of($sum->opening ?? '0')->toScale(2),
                'payments' => (int) ($sum->payments ?? 0),
                'last_on' => $sum->last_on ?? null,
            ];
        }

        usort($people, fn (array $a, array $b) => $b['balance']->abs()->compareTo($a['balance']->abs()) ?: strcasecmp($a['name'], $b['name']));

        return [
            'owed_to_you' => (string) $owedToYou,
            'you_owe' => (string) $youOwe,
            'people' => array_map(fn (array $person) => [...$person, 'balance' => (string) $person['balance']], $people),
        ];
    }

    /** @param string|null $opening what was owed before the records start, below zero when the user owed it */
    public function create(User $user, string $name, ?string $opening): LedgerAccount
    {
        return DB::transaction(function () use ($user, $name, $opening): LedgerAccount {
            $shared = ['type' => AccountType::Asset, 'subtype' => AccountSubtype::Person, 'colour' => '#6D28D9'];
            // Made with the first person, so that nobody else sees an empty heading.
            $heading = $user->ledgerAccounts()->firstOrCreate(['code' => SystemAccount::People->value], ['name' => 'Lent and borrowed', 'is_system' => true, ...$shared]);
            $person = $user->ledgerAccounts()->create(['parent_id' => $heading->id, 'name' => $name, ...$shared]);
            $this->setOpening($person, $opening);

            return $person;
        });
    }

    public function update(LedgerAccount $person, string $name, ?string $opening): void
    {
        DB::transaction(function () use ($person, $name, $opening): void {
            $person->update(['name' => $name]);
            $this->setOpening($person, $opening);
        });
    }

    public function delete(LedgerAccount $person): void
    {
        DB::transaction(function () use ($person): void {
            $this->setOpening($person, null);

            if ($person->journalLines()->exists()
                || BankTransaction::where('ledger_account_id', $person->id)->exists()
                || GroupedEntry::where('ledger_account_id', $person->id)->exists()) {
                throw new ConflictException('Payments are filed under this person. Choose another category for them first.');
            }

            $person->delete();
        });
    }

    private function setOpening(LedgerAccount $person, ?string $opening): void
    {
        $amount = BigDecimal::of($opening ?? '0')->toScale(2);
        $entry = $this->openingEntry($person);
        $line = $entry?->lines()->where('ledger_account_id', $person->id)->sole();
        $old = $line === null ? BigDecimal::zero() : BigDecimal::of($line->debit)->minus($line->credit);

        if ($amount->isEqualTo($old)) {
            return;
        }

        $date = $entry?->entry_date->toDateString() ?? Period::today()->toDateString();
        $this->lock->ensureOpen($person->user_id, [$date]);
        $this->lock->record($person->user_id, [$date], AuditAction::OpeningBalanceChanged, $person, ['account' => $person->name, 'balance' => (string) $amount]);
        $entry?->delete();

        if (! $amount->isZero()) {
            $user = $person->user;
            $equity = $user->ledgerAccounts()->system(SystemAccount::OpeningBalances)->firstOrFail();
            $theyOwe = $amount->isPositive();

            $this->ledger->move($user, $date, self::BEFORE, EntrySource::OpeningBalance, $theyOwe ? $person : $equity, $theyOwe ? $equity : $person, $amount->abs());
        }
    }

    private function openingEntry(LedgerAccount $person): ?JournalEntry
    {
        return JournalEntry::where('user_id', $person->user_id)
            ->where('source', EntrySource::OpeningBalance)
            ->whereHas('lines', fn (Builder $line) => $line->where('ledger_account_id', $person->id))
            ->first();
    }
}
