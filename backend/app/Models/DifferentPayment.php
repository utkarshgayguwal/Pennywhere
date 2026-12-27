<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The user's answer that an entry added by hand is not a certain bank row, so that the app does not ask again.
 */
#[Fillable(['user_id', 'journal_entry_id', 'bank_transaction_id'])]
class DifferentPayment extends Model {}
