<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A statement that could not be read. The import itself is gone once the user tries again, and an admin
 * still needs to see that a bank's statements fail.
 */
#[Fillable(['user_id', 'bank_id', 'reason'])]
class ImportFailure extends Model
{
    public const null UPDATED_AT = null;

    /** Admins read the reason, so account numbers, dates and page numbers are taken out of it. */
    public static function record(BankAccount $account, string $message): void
    {
        self::create([
            'user_id' => $account->user_id,
            'bank_id' => $account->bank_id,
            'reason' => preg_replace('/\d+(?:-\d+)*/', '…', $message),
        ]);
    }

    /** @return BelongsTo<Bank, $this> */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }
}
