<?php

namespace App\Services\Imports;

use App\Enums\CategorySource;
use App\Enums\ImportStatus;
use App\Models\StatementImport;
use App\Services\Accounts\OwnUpiIds;
use Illuminate\Support\Facades\DB;

/**
 * Brings statements that wait for review up to date after the user changed a rule, shop, person or own UPI ID.
 */
class PreviewCategorizer
{
    /** Rows the user or a refund decided are not in this list, so they stay as they are. */
    private const array AUTOMATIC = [CategorySource::None, CategorySource::Merchant, CategorySource::Rule, CategorySource::Transfer];

    public function __construct(private readonly CategorySuggester $suggester, private readonly OwnUpiIds $own) {}

    public function refresh(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $imports = StatementImport::where('user_id', $userId)->where('status', ImportStatus::Ready)->with('bankAccount.bank')->lockForUpdate()->get();
            $rules = $this->suggester->rulesFor($userId);
            $ownIds = $this->own->of($userId);

            foreach ($imports as $import) {
                $rows = $import->transactions()->whereIn('category_source', self::AUTOMATIC)->with('merchant.defaultCategory')->get();

                foreach ($rows as $row) {
                    $account = $import->bankAccount;
                    // A transfer can also come from the statement of the other account, which nothing here changes.
                    $paired = $row->category_source === CategorySource::Transfer
                        ? $this->suggester->paired($account, $row->direction, $row->amount, $row->transaction_date->toDateString(), $row->upi_number)
                        : null;
                    $row->update($paired ?? $this->suggester->choose($account, $row->direction, $row->narration, $row->merchant, $rules, $ownIds));
                }
            }
        });
    }
}
