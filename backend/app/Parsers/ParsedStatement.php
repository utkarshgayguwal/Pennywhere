<?php

namespace App\Parsers;

use Brick\Math\BigDecimal;

/**
 * A statement's rows, oldest first, with the checks that prove none is missing.
 */
final readonly class ParsedStatement
{
    /** @param non-empty-list<StatementRow> $rows */
    public function __construct(public array $rows, public ?string $accountNumber = null) {}

    /** Statements do not always print it, so it is worked out from the first row. */
    public function openingBalance(): BigDecimal
    {
        return $this->rows[0]->balance->minus($this->rows[0]->change());
    }

    public function closingBalance(): BigDecimal
    {
        return $this->rows[count($this->rows) - 1]->balance;
    }

    /** The closing balance minus what the rows add up to. Zero when nothing is missing. */
    public function difference(): BigDecimal
    {
        $expected = $this->openingBalance();

        foreach ($this->rows as $row) {
            $expected = $expected->plus($row->change());
        }

        return $this->closingBalance()->minus($expected);
    }

    /**
     * Every place where a balance does not follow from the one before it.
     *
     * @return list<array{date: string, page: int, expected: string, actual: string}>
     */
    public function breaks(): array
    {
        $breaks = [];

        foreach ($this->rows as $index => $row) {
            $expected = $index === 0 ? $row->balance : $this->rows[$index - 1]->balance->plus($row->change());

            if (! $expected->isEqualTo($row->balance)) {
                $breaks[] = [
                    'date' => $row->date,
                    'page' => $row->page,
                    'expected' => (string) $expected->toScale(2),
                    'actual' => (string) $row->balance,
                ];
            }
        }

        return $breaks;
    }

    public function firstDate(): string
    {
        return min(array_column($this->rows, 'date'));
    }

    public function lastDate(): string
    {
        return max(array_column($this->rows, 'date'));
    }
}
