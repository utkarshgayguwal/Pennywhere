<?php

namespace App\Parsers;

/**
 * Where the amount columns of a table sit on the page.
 */
final readonly class AmountColumns
{
    /** @param array{float, float}|null $reference */
    public function __construct(
        private float $amountsLeft,
        private float $out,
        private float $in,
        private ?array $reference = null,
    ) {}

    /** Whether a word sits under the heading of the reference column. */
    public function isReference(Word $word): bool
    {
        return $this->reference !== null && $word->right > $this->reference[0] && $word->left < $this->reference[1];
    }

    /** Words centred right of this are amounts, not part of the description. */
    public function amountsLeft(): float
    {
        return $this->amountsLeft;
    }

    /**
     * Reads money out, money in and balance from the right side of a row. Returns null when it is not a row.
     *
     * @param  list<Word>  $words
     * @param  callable(string): bool  $isAmount
     * @return array{out: ?string, in: ?string, balance: string}|null
     */
    public function read(array $words, callable $isAmount, string $empty): ?array
    {
        $words = array_values(array_filter($words, fn (Word $word) => $word->text === $empty || $isAmount($word->text)));
        $balance = array_pop($words);

        if ($balance === null || ! $isAmount($balance->text)) {
            return null;
        }

        $cells = ['out' => null, 'in' => null, 'balance' => $balance->text];

        foreach ($words as $index => $word) {
            // With both cells filled in, their order is certain. Otherwise the nearer column wins.
            $column = count($words) === 2
                ? ['out', 'in'][$index]
                : (abs($word->centre() - $this->out) <= abs($word->centre() - $this->in) ? 'out' : 'in');

            if ($word->text !== $empty) {
                $cells[$column] = $word->text;
            }
        }

        return $cells;
    }
}
