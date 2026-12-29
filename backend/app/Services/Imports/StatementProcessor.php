<?php

namespace App\Services\Imports;

use App\Enums\ImportStatus;
use App\Exceptions\StatementException;
use App\Models\BankAccount;
use App\Models\StatementImport;
use App\Parsers\ParsedStatement;
use App\Parsers\ParserRegistry;
use App\Parsers\StatementRow;
use App\Parsers\Word;
use App\Services\Accounts\OwnUpiIds;
use App\Services\Merchants\MerchantResolver;
use Illuminate\Support\Facades\DB;

/**
 * Turns the words of a statement into rows the user can preview. Nothing reaches the ledger here.
 */
class StatementProcessor
{
    public function __construct(
        private readonly ParserRegistry $parsers,
        private readonly AccountNumberMasker $masker,
        private readonly CategorySuggester $categories,
        private readonly MerchantResolver $merchants,
        private readonly OwnUpiIds $own,
    ) {}

    /** @param list<Word> $words */
    public function process(int $importId, array $words): void
    {
        DB::transaction(function () use ($importId, $words): void {
            $import = StatementImport::with('bankAccount.bank')->lockForUpdate()->find($importId);

            // The user may have discarded it while it waited in the queue.
            if ($import?->status !== ImportStatus::Processing) {
                return;
            }

            $account = $import->bankAccount;
            $statement = $this->parsers->for($account->bank)->parse($words);
            $this->ensureSameAccount($account, $statement);

            $rows = $this->hashed($statement);
            $known = $account->transactions()->whereIn('row_hash', array_keys($rows))->pluck('row_hash')->flip();
            $new = array_diff_key($rows, $known->all());

            $rules = $this->categories->rulesFor($import->user_id);
            $ownIds = $this->own->of($import->user_id);

            foreach ($new as $hash => $row) {
                $merchant = $row->payee === null ? null : $this->merchants->resolve($import->user_id, $row->payee);
                $narration = $this->masker->mask($row->narration, $row->upiNumber);
                $import->transactions()->create([
                    'user_id' => $import->user_id,
                    'bank_account_id' => $account->id,
                    'transaction_date' => $row->date,
                    'post_date' => $row->postDate,
                    'narration' => $narration,
                    'reference' => $row->reference,
                    'upi_number' => $row->upiNumber,
                    'direction' => $row->direction,
                    'amount' => (string) $row->amount,
                    'balance_after' => (string) $row->balance,
                    'row_hash' => $hash,
                    'source_page' => $row->page,
                    'merchant_id' => $merchant?->id,
                    ...$this->categories->paired($account, $row->direction, (string) $row->amount, $row->date, $row->upiNumber)
                        ?? $this->categories->choose($account, $row->direction, $narration, $merchant, $rules, $ownIds),
                ]);
            }

            $import->update([
                'status' => ImportStatus::Ready,
                'period_start' => $statement->firstDate(),
                'period_end' => $statement->lastDate(),
                'opening_balance' => (string) $statement->openingBalance(),
                'closing_balance' => (string) $statement->closingBalance(),
                'balance_difference' => (string) $statement->difference(),
                'balance_breaks' => $statement->breaks(),
                'new_rows' => count($new),
                'duplicate_rows' => count($rows) - count($new),
            ]);
        });
    }

    /**
     * Keys each row by what makes it the same bank line in another statement. Spaces are left out,
     * because a description can wrap differently. Identical rows are told apart by counting them.
     *
     * @return array<string, StatementRow>
     */
    private function hashed(ParsedStatement $statement): array
    {
        $rows = [];
        $seen = [];

        foreach ($statement->rows as $row) {
            $content = implode('|', [
                $row->date,
                $row->amount,
                $row->direction->value,
                preg_replace('/\s+/', '', $row->narration),
                $row->reference,
                $row->balance,
            ]);
            $seen[$content] = ($seen[$content] ?? 0) + 1;

            // Keyed, because the unmasked description can contain an account number.
            $rows[hash_hmac('sha256', $content.'|'.$seen[$content], config('app.key'))] = $row;
        }

        return $rows;
    }

    private function ensureSameAccount(BankAccount $account, ParsedStatement $statement): void
    {
        $printed = $statement->accountNumber;

        if ($account->account_number === null || $printed === null) {
            return;
        }

        $lastFour = substr($printed, -4);
        $isSame = ctype_digit($printed)
            ? ltrim($account->account_number, '0') === ltrim($printed, '0')
            : $account->last_four === $lastFour;

        if (! $isSame) {
            throw new StatementException("This statement is for an account ending in {$lastFour}, not {$account->last_four}.");
        }
    }
}
