<?php

namespace App\Services\NetWorth;

use App\Enums\AccountSubtype;
use App\Enums\AccountType;
use App\Enums\EntrySource;
use App\Models\AccountValuation;
use App\Models\BankAccount;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * What the user owns, less what they owe. The ledger knows what was paid, not what a fund is worth today, so the user can
 * type a value for a day. Payments after that day are added to it, and those before it are taken off to look back.
 */
class NetWorthService
{
    private const int MONTHS = 24;

    /** Money an account had before its records start was there on every earlier day too. */
    private const string ALWAYS = '0001-01-01';

    /** @return array<string, mixed> */
    public function show(User $user): array
    {
        $accounts = $this->accountsOf($user);
        $balances = $this->balances($accounts);
        $today = Period::today()->toDateString();

        $months = array_map(
            fn (string $day) => ['month' => substr($day, 0, 7), 'day' => $day, ...$this->totals($accounts, $balances, $day)],
            $this->monthEnds($user),
        );
        $totals = $this->totals($accounts, $balances, $today);
        $previous = $months[count($months) - 2] ?? null;

        return [
            'date' => $today,
            ...$totals,
            // Since the end of last month. Null when the records start in this one.
            'change' => $previous === null ? null : [
                'since' => $previous['day'],
                'amount' => (string) BigDecimal::of($totals['net_worth'])->minus($previous['net_worth']),
            ],
            'months' => $months,
            'accounts' => $accounts->map(function (LedgerAccount $account) use ($balances, $today): array {
                $raw = $this->rawValue($account, $balances[$account->id] ?? [], $today);
                $isPerson = $account->subtype === AccountSubtype::Person;
                // Someone the user owes.
                $isDebt = $isPerson && $raw->isNegative();

                return [
                    'id' => $account->id,
                    'name' => $account->fullName(),
                    'type' => $isDebt ? AccountType::Liability : $account->type,
                    'is_bank' => $account->subtype === AccountSubtype::Bank,
                    'is_person' => $isPerson,
                    'amount' => (string) ($isDebt ? $raw->abs() : $this->counted($account, $raw)),
                    // More was taken out, or paid back, than the records say there was. So the user has to say what is left.
                    'needs_value' => $account->subtype !== AccountSubtype::Bank && ! $isPerson && $raw->isNegative(),
                    'values' => $account->valuations->map->only('id', 'valued_on', 'amount')
                        ->map(fn (array $value) => [...$value, 'valued_on' => $value['valued_on']->toDateString()])->reverse()->values(),
                ];
            })->sortBy([['type', 'asc'], ['is_bank', 'desc'], ['name', 'asc']])->values(),
        ];
    }

    /**
     * What everything the user owns was worth at the end of some days. Not what people owe them, because that holds no savings.
     *
     * @param  list<string>  $days
     * @return array<int, array{name: string, since: ?string, values: array<string, BigDecimal>}> by account id, with the first day that is known
     */
    public function assetsOn(User $user, array $days): array
    {
        $accounts = $this->accountsOf($user)->where('type', AccountType::Asset)->reject(fn (LedgerAccount $account) => $account->subtype === AccountSubtype::Person);
        $balances = $this->balances($accounts);

        return $accounts->mapWithKeys(function (LedgerAccount $account) use ($balances, $days): array {
            $known = $balances[$account->id] ?? [];
            // An opening balance has no day of its own: the first payment after it has.
            $first = collect(array_keys($known))->reject(self::ALWAYS)->push($account->valuations->first()?->valued_on->toDateString())->filter()->min();

            return [$account->id => [
                'name' => $account->fullName(),
                'since' => $first,
                'values' => collect($days)->mapWithKeys(fn (string $day) => [$day => $this->counted($account, $this->rawValue($account, $known, $day))])->all(),
            ]];
        })->all();
    }

    /** One value per day, so a second one corrects the first. */
    public function setValue(LedgerAccount $account, string $date, string $amount): void
    {
        AccountValuation::updateOrCreate(
            ['ledger_account_id' => $account->id, 'valued_on' => $date],
            ['user_id' => $account->user_id, 'amount' => $amount],
        );
    }

    /** Before the payments of a category move to another: on each day with a value, the other gets the value of both together. */
    public function merge(LedgerAccount $category, LedgerAccount $into): void
    {
        $both = (new Collection([$category, $into]))->load('valuations');
        $balances = $this->balances($both);
        $days = $both->flatMap->valuations->map(fn (AccountValuation $value) => $value->valued_on->toDateString())->unique();
        $sums = $days->mapWithKeys(fn (string $day) => [$day => (string) $this->sum($both, $balances, $day)]);

        $sums->each(fn (string $amount, string $day) => $this->setValue($into, $day, $amount));
    }

    /** @return Collection<int, LedgerAccount> everything that holds money, has a worth or is owed */
    private function accountsOf(User $user): Collection
    {
        return $user->ledgerAccounts()
            ->whereIn('type', [AccountType::Asset, AccountType::Liability])
            // Not the heading above the bank accounts.
            ->where(fn (Builder $query) => $query->whereNot('subtype', AccountSubtype::Bank)->orWhereIn('id', BankAccount::select('ledger_account_id')))
            ->exceptPeopleHeading()
            ->with('parent', 'valuations')
            ->get();
    }

    /**
     * @param  Collection<int, LedgerAccount>  $accounts
     * @return array<int, array<string, BigDecimal>> account id => day => what the ledger says after that day, only for days with a change
     */
    private function balances(Collection $accounts): array
    {
        $rows = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->whereIn('journal_lines.ledger_account_id', $accounts->modelKeys())
            ->selectRaw('journal_lines.ledger_account_id AS id, CASE WHEN journal_entries.source = ? THEN ? ELSE journal_entries.entry_date END AS day, SUM(journal_lines.debit - journal_lines.credit) AS moved', [EntrySource::OpeningBalance->value, self::ALWAYS])
            ->groupBy('id', 'day')
            ->orderBy('day')
            ->toBase()
            ->get();
        $balances = [];

        foreach ($rows as $row) {
            $balances[$row->id][$row->day] = $this->on($balances[$row->id] ?? [], $row->day)->plus($row->moved)->toScale(2);
        }

        return $balances;
    }

    /** @param array<string, BigDecimal> $balances */
    private function on(array $balances, string $day): BigDecimal
    {
        $last = null;

        foreach ($balances as $changedOn => $balance) {
            if ($changedOn > $day) {
                break;
            }

            $last = $balance;
        }

        return $last ?? BigDecimal::of('0.00');
    }

    /**
     * What it was worth, or what was owed. Below zero when the records can't be complete.
     *
     * @param  array<string, BigDecimal>  $balances
     */
    private function rawValue(LedgerAccount $account, array $balances, string $day): BigDecimal
    {
        $balance = fn (string $day) => $account->type === AccountType::Liability ? $this->on($balances, $day)->negated() : $this->on($balances, $day);
        $values = $account->valuations;
        // The newest value by then. A day before the first one counts back from it.
        $known = $values->last(fn (AccountValuation $value) => $value->valued_on->toDateString() <= $day) ?? $values->first();

        return $known === null ? $balance($day) : $balance($day)->minus($balance($known->valued_on->toDateString()))->plus($known->amount);
    }

    /** Only a bank account can really go below zero. Its balance comes from the bank. */
    private function counted(LedgerAccount $account, BigDecimal $raw): BigDecimal
    {
        return $raw->isNegative() && $account->subtype !== AccountSubtype::Bank ? BigDecimal::of('0.00') : $raw;
    }

    /**
     * @param  Collection<int, LedgerAccount>  $accounts
     * @param  array<int, array<string, BigDecimal>>  $balances
     */
    private function sum(Collection $accounts, array $balances, string $day): BigDecimal
    {
        return $accounts->reduce(
            fn (BigDecimal $sum, LedgerAccount $account) => $sum->plus($this->counted($account, $this->rawValue($account, $balances[$account->id] ?? [], $day))),
            BigDecimal::of('0.00'),
        );
    }

    /**
     * @param  Collection<int, LedgerAccount>  $accounts
     * @param  array<int, array<string, BigDecimal>>  $balances
     * @return array{owned: string, owed: string, net_worth: string}
     */
    private function totals(Collection $accounts, array $balances, string $day): array
    {
        [$people, $others] = $accounts->partition(fn (LedgerAccount $account) => $account->subtype === AccountSubtype::Person);
        $owned = $this->sum($others->where('type', AccountType::Asset), $balances, $day);
        $owed = $this->sum($others->where('type', AccountType::Liability), $balances, $day);

        foreach ($people as $person) {
            $balance = $this->rawValue($person, $balances[$person->id] ?? [], $day);
            [$owned, $owed] = $balance->isNegative() ? [$owned, $owed->minus($balance)] : [$owned->plus($balance), $owed];
        }

        return ['owned' => (string) $owned, 'owed' => (string) $owed, 'net_worth' => (string) $owned->minus($owed)];
    }

    /** @return list<string> the last day of each month since the records start, and today for the current one */
    private function monthEnds(User $user): array
    {
        $first = collect([$user->journalEntries()->min('entry_date'), AccountValuation::where('user_id', $user->id)->min('valued_on')])->filter()->min();

        if ($first === null) {
            return [];
        }

        $today = Period::today();
        $from = CarbonImmutable::parse($first)->max($today->startOfMonth()->subMonths(self::MONTHS - 1));

        return array_map(
            fn (string $month) => Period::month($month)->to->min($today)->toDateString(),
            Period::until($from->toDateString())->monthNames(),
        );
    }
}
