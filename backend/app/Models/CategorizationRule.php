<?php

namespace App\Models;

use App\Enums\RuleOperator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A keyword that decides a category. The lowest priority number is tried first.
 */
#[Fillable(['priority', 'operator', 'value', 'ledger_account_id', 'is_active'])]
class CategorizationRule extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['operator' => RuleOperator::class, 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<LedgerAccount, $this> */
    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }

    /** Ignores spaces and capitals, because banks cut words anywhere. */
    public function matches(string $narration): bool
    {
        $value = self::compact($this->value);

        if ($this->operator === RuleOperator::StartsWord) {
            $letters = array_map(fn (string $letter) => preg_quote($letter, '/'), mb_str_split($value));

            return preg_match('/(?<!\p{L})'.implode('\s*', $letters).'/iu', $narration) === 1;
        }

        return str_contains(self::compact($narration), $value);
    }

    private static function compact(string $text): string
    {
        return mb_strtolower(preg_replace('/\s+/', '', $text));
    }
}
