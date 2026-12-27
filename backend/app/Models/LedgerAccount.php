<?php

namespace App\Models;

use App\Enums\AccountSubtype;
use App\Enums\AccountType;
use App\Enums\CategoryKind;
use App\Enums\Direction;
use App\Enums\SystemAccount;
use App\Services\Categories\StarterChartOfAccounts;
use Database\Factories\LedgerAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One row of the chart of accounts. Categories are ledger accounts too.
 */
#[Fillable(['parent_id', 'code', 'name', 'type', 'subtype', 'colour', 'icon', 'is_system', 'archived_at'])]
class LedgerAccount extends Model
{
    /** @use HasFactory<LedgerAccountFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'subtype' => AccountSubtype::class,
            'is_system' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return HasMany<JournalLine, $this> */
    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    /** @return HasMany<AccountValuation, $this> oldest first */
    public function valuations(): HasMany
    {
        return $this->hasMany(AccountValuation::class)->orderBy('valued_on');
    }

    /** @param Builder<self> $query */
    public function scopeCategories(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereIn('type', [AccountType::Income, AccountType::Expense])
            ->orWhere(fn (Builder $query) => $query
                ->where('type', AccountType::Asset)
                ->where('subtype', AccountSubtype::Investment)));
    }

    /**
     * Accounts a transaction can be filed under: categories, plus cash, wallets, cards and loans,
     * where money moves but is not spent.
     *
     * @param  Builder<self>  $query
     */
    public function scopeChoices(Builder $query): void
    {
        $query->whereNull('archived_at')
            ->where('type', '!=', AccountType::Equity)
            ->where(fn (Builder $query) => $query->whereNull('subtype')->orWhere('subtype', '!=', AccountSubtype::Bank))
            ->exceptPeopleHeading();
    }

    /** @param Builder<self> $query */
    public function scopePeople(Builder $query): void
    {
        $query->where('subtype', AccountSubtype::Person)->whereNotNull('parent_id');
    }

    /** @param Builder<self> $query everything but the line that only holds the people together */
    public function scopeExceptPeopleHeading(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('code')->orWhereNot('code', SystemAccount::People));
    }

    /**
     * Accounts a payment can be made from or into: the user's bank accounts, cash, wallets, cards and loans, and people,
     * who can pay for the user.
     *
     * @param  Builder<self>  $query
     */
    public function scopeHoldingMoney(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereIn('id', BankAccount::select('ledger_account_id'))
            ->orWhere(fn (Builder $query) => $query->people())
            ->orWhere(fn (Builder $query) => $query->whereNull('archived_at')
                ->whereIn('subtype', [AccountSubtype::Cash, AccountSubtype::Wallet, AccountSubtype::CreditCard, AccountSubtype::Loan])));
    }

    /** @param Builder<self> $query */
    public function scopeOfKind(Builder $query, CategoryKind $kind): void
    {
        $query->where('type', $kind->type())->where('subtype', $kind->subtype());
    }

    /** @param Builder<self> $query */
    public function scopeSystem(Builder $query, SystemAccount $account): void
    {
        $query->where('code', $account->value);
    }

    public function categoryKind(): ?CategoryKind
    {
        return match (true) {
            $this->type === AccountType::Expense => CategoryKind::Expense,
            $this->type === AccountType::Income => CategoryKind::Income,
            $this->subtype === AccountSubtype::Investment => CategoryKind::Investment,
            default => null,
        };
    }

    /**
     * Whether money moving this way can be filed here by itself. Money coming in is never spending, except from
     * friends: they pay for each other in turn, so one category holds both sides and shows the user's own share.
     */
    public function accepts(Direction $direction): bool
    {
        return ! $this->isArchived() && match ($this->type) {
            AccountType::Expense => $direction === Direction::Out || $this->code === StarterChartOfAccounts::FRIENDS,
            AccountType::Income => $direction === Direction::In,
            default => true,
        };
    }

    /** Such as "Food > Groceries". */
    public function fullName(): string
    {
        return $this->parent === null ? $this->name : "{$this->parent->name} > {$this->name}";
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }
}
