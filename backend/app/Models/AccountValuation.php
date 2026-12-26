<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * What an investment was worth, or what was still owed on a loan, at the end of a day. The user types it, because no payment shows it.
 */
#[Fillable(['user_id', 'ledger_account_id', 'valued_on', 'amount'])]
class AccountValuation extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['valued_on' => 'date:Y-m-d', 'amount' => 'decimal:2'];
    }
}
