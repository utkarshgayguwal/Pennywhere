<?php

namespace App\Http\Resources\Ledger;

use App\Models\BankTransaction;
use App\Models\JournalLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of an account, together with the accounts on the other side of its entry.
 *
 * @mixin JournalLine
 */
class LedgerEntryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->journalEntry->entry_date->toDateString(),
            'description' => $this->journalEntry->description,
            'debit' => $this->debit,
            'credit' => $this->credit,
            'balance' => $this->balance,
            'other_accounts' => $this->journalEntry->lines
                ->reject(fn (JournalLine $line) => $line->ledger_account_id === $this->ledger_account_id)
                ->map(fn (JournalLine $line) => ['id' => $line->ledger_account_id, 'name' => $line->ledgerAccount->fullName()])
                ->values(),
            // Where it can be looked up: a transfer is on the statements of both accounts.
            'statements' => $this->journalEntry->bankTransactions->map(fn (BankTransaction $transaction) => [
                'import_id' => $transaction->statement_import_id,
                'account' => $transaction->bankAccount->nickname,
                'page' => $transaction->source_page,
            ]),
        ];
    }
}
