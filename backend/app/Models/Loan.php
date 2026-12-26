<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A loan as the user typed it from the bank's papers. It is only for planning and is not part of the ledger.
 */
#[Fillable(['user_id', 'name', 'owed_amount', 'owed_on', 'yearly_rate', 'emi', 'emi_day'])]
class Loan extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['owed_amount' => 'decimal:2', 'owed_on' => 'date:Y-m-d', 'yearly_rate' => 'decimal:3', 'emi' => 'decimal:2', 'emi_day' => 'integer'];
    }
}
