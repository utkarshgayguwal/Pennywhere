<?php

namespace App\Parsers;

/**
 * What a bank calls its amount columns, and the first word of its reference column if that one holds anything.
 */
final readonly class AmountHeaders
{
    public function __construct(
        public string $out,
        public string $in,
        public string $balance = 'Balance',
        public ?string $reference = null,
    ) {}

    /** Finds the columns when this line is the table header. */
    public function locate(Line $line): ?AmountColumns
    {
        $out = $this->position($line, $this->out);
        $in = $this->position($line, $this->in);

        if (! $out || $in === null || $this->position($line, $this->balance) === null) {
            return null;
        }

        $words = $line->words;
        $outCentre = $words[$out]->centre();
        $inCentre = $words[$in]->centre();

        return new AmountColumns(
            // The heading before may be much shorter than the text below it, so also measure from the amounts.
            amountsLeft: max($words[$out - 1]->right, $outCentre - ($inCentre - $outCentre) * 0.6),
            out: $outCentre,
            in: $inCentre,
            reference: $this->referenceSpan($line),
        );
    }

    /** @return array{float, float}|null */
    private function referenceSpan(Line $line): ?array
    {
        foreach ($this->reference === null ? [] : $line->words as $index => $word) {
            $next = $line->words[$index + 1] ?? null;

            // "Transaction Date" is another column.
            if (strcasecmp($word->text, $this->reference) !== 0 || strcasecmp($next->text ?? '', 'Date') === 0) {
                continue;
            }

            return [$word->left, strcasecmp($next->text ?? '', 'ID') === 0 ? $next->right : $word->right];
        }

        return null;
    }

    /** Also matches a heading with its unit attached, such as "Debit(INR)". */
    private function position(Line $line, string $label): ?int
    {
        return array_find_key(
            $line->words,
            fn (Word $word) => preg_match('/^'.preg_quote($label, '/').'(?![a-z])/i', $word->text) === 1,
        );
    }
}
