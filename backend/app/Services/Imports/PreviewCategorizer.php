<?php

namespace App\Services\Imports;

use App\Enums\CategorySource;
use App\Enums\ImportStatus;
use App\Models\StatementImport;
use Illuminate\Support\Facades\DB;

/**
 * Brings statements that wait for review up to date after the user changed a rule, shop or person.
 */
class PreviewCategorizer
{
    /** Rows the user, a refund or a transfer decided are not in this list, so they stay as they are. */
    private const array AUTOMATIC = [CategorySource::None, CategorySource::Merchant, CategorySource::Rule];

    public function __construct(private readonly CategorySuggester $suggester) {}

    public function refresh(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $imports = StatementImport::where('user_id', $userId)->where('status', ImportStatus::Ready)->lockForUpdate()->get();
            $rules = $this->suggester->rulesFor($userId);

            foreach ($imports as $import) {
                $rows = $import->transactions()->whereIn('category_source', self::AUTOMATIC)->with('merchant.defaultCategory')->get();

                foreach ($rows as $row) {
                    $row->update($this->suggester->choose($userId, $row->direction, $row->narration, $row->merchant, $rules));
                }
            }
        });
    }
}
