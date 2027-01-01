<?php

namespace App\Services\Accounts;

use App\Models\BankAccount;
use App\Models\UpiId;
use App\Parsers\ParserRegistry;
use Illuminate\Database\Eloquent\Collection;

/**
 * Tells whether the other side of a payment is another account of the same user, by the UPI IDs the user saved.
 */
class OwnUpiIds
{
    /** SBI prints 8 to 10 characters of a UPI ID. Fewer would fit too many people. */
    private const int SHORTEST = 8;

    public function __construct(private readonly ParserRegistry $parsers) {}

    /** @return Collection<int, UpiId> */
    public function of(int $userId): Collection
    {
        return UpiId::where('user_id', $userId)->with('bankAccount.bank', 'bankAccount.ledgerAccount', 'bankAccount.user')->orderBy('id')->get();
    }

    /**
     * @param  Collection<int, UpiId>  $ids  all of the user's, from of()
     * @param  string  $narration  as it is saved
     * @return BankAccount|null null as well when it could be more than one account
     */
    public function otherAccount(Collection $ids, BankAccount $account, string $narration): ?BankAccount
    {
        if ($ids->isEmpty()) {
            return null;
        }

        $parser = $this->parsers->for($account->bank);
        $payee = $parser?->payee($narration);

        if ($payee?->upiId === null) {
            return null;
        }

        $exact = $ids->first(fn (UpiId $id) => strtolower($id->upi_id) === $payee->upiId);

        if ($exact !== null) {
            return $exact->bank_account_id === $account->id ? null : $exact->bankAccount;
        }

        if (! $parser->shortensUpiIds() || strlen($payee->upiId) < self::SHORTEST) {
            return null;
        }

        // The start alone can be someone else's, so the bank has to be the right one too.
        $accounts = $ids
            ->filter(fn (UpiId $id) => str_starts_with(strtolower($id->upi_id), $payee->upiId)
                && $this->parsers->for($id->bankAccount->bank)?->bankCode() === $payee->bankCode)
            ->map(fn (UpiId $id) => $id->bankAccount)
            ->unique('id');

        return $accounts->count() === 1 && $accounts->first()->id !== $account->id ? $accounts->first() : null;
    }
}
