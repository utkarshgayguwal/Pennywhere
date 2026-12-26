<?php

namespace App\Parsers;

/**
 * What a bank calls its amount columns.
 */
final readonly class AmountHeaders
{
    public function __construct(public string $out, public string $in, public string $balance = 'Balance') {}

    /** Finds the columns when this line is the table header. */
    public function locate(Line $line): ?AmountColumns
    {
        $found = [];
        $previous = [];

        foreach ($line->words as $index => $word) {
            foreach (['out' => $this->out, 'in' => $this->in, 'balance' => $this->balance] as $key => $label) {
                if (strcasecmp($word->text, $label) === 0) {
                    $found[$key] = $word;
                    $previous[$key] = $line->words[$index - 1] ?? null;
                }
            }
        }

        if (count($found) !== 3 || ! isset($previous['out'])) {
            return null;
        }

        return new AmountColumns(
            amountsLeft: $previous['out']->right,
            out: $found['out']->centre(),
            in: $found['in']->centre(),
        );
    }
}
