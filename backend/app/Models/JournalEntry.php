<?php

namespace App\Models;

use App\Enums\Direction;
use App\Enums\EntrySource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One event in the books, such as a purchase. Create it through LedgerService so that it always balances.
 */
#[Fillable(['user_id', 'entry_date', 'description', 'source', 'own_account_id'])]
class JournalEntry extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'entry_date' => 'date:Y-m-d',
            'source' => EntrySource::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<LedgerAccount, $this> for an entry added by hand: the cash, card or bank side */
    public function ownAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'own_account_id');
    }

    /** @return HasMany<JournalLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    /** @return HasMany<BankTransaction, $this> two for a transfer between own accounts */
    public function bankTransactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }

    /** For when another entry about the same payment goes away, or splits off from this one. */
    public function takeTagsOf(self $other): void
    {
        $this->tags()->syncWithoutDetaching($other->tags()->pluck('tags.id'));
    }

    /** Two bank rows share a transfer, so it is no longer the user's own entry about one of them. */
    public function becomeTransfer(): void
    {
        $this->update(['source' => EntrySource::Import, 'own_account_id' => null]);
    }

    /** The line of the account that was paid from or into. For an entry added by hand. */
    public function ownLine(): JournalLine
    {
        return $this->lines->firstOrFail('ledger_account_id', $this->own_account_id);
    }

    /** The line opposite the own account of an entry added by hand. */
    public function categoryLine(): JournalLine
    {
        return $this->lines->firstOrFail(fn (JournalLine $line) => $line->ledger_account_id !== $this->own_account_id);
    }

    /** Seen from the own account of an entry added by hand. */
    public function direction(): Direction
    {
        return $this->ownLine()->credit === '0.00' ? Direction::In : Direction::Out;
    }

    /** Of an entry with two lines, which both have it. */
    public function amount(): string
    {
        return $this->direction() === Direction::In ? $this->ownLine()->debit : $this->ownLine()->credit;
    }
}
