<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A UPI ID of the user, with the account its money goes to. A payment to it is a transfer, not spending.
 */
#[Fillable(['user_id', 'bank_account_id', 'upi_id'])]
#[Hidden(['lookup_hash'])]
class UpiId extends Model
{
    protected static function booted(): void
    {
        static::saving(function (self $record): void {
            $record->lookup_hash = self::hash($record->upi_id);
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['upi_id' => 'encrypted'];
    }

    /** @return BelongsTo<BankAccount, $this> */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /** Keyed, because UPI IDs are easy to guess from a plain hash. */
    public static function hash(string $upiId): string
    {
        return hash_hmac('sha256', strtolower($upiId), config('app.key'));
    }
}
