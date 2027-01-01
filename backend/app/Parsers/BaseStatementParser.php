<?php

namespace App\Parsers;

use App\Enums\Direction;
use App\Exceptions\StatementException;
use Brick\Math\BigDecimal;
use DateTimeImmutable;

/**
 * Reads any statement that is a table with a running balance after every row. Each bank extends
 * this and states only what differs.
 *
 * It works from where words sit on the page. A row is found by its date and balance. The lines of
 * its description are the ones next to it, wherever the bank places them.
 */
abstract class BaseStatementParser
{
    private const string AMOUNT = '/^-?\d[\d,]*\.\d{2}$/';

    /** Lines further apart than this many line heights do not belong together. */
    private const float MAX_LINE_GAP = 1.8;

    /** How many stray lines to consider when a description is missing its end. */
    private const int MAX_LOOSE_LINES = 10;

    /** Header text of the money out, money in and balance columns, which share one line. */
    abstract protected function amountHeaders(): AmountHeaders;

    /** Matches every word that can appear in the table header. */
    abstract protected function headerWord(): string;

    abstract protected function dateFormat(): string;

    /** Finds the 12-digit UPI number in a description from which all spaces were removed. */
    abstract protected function upiNumber(string $compactNarration): ?string;

    /** The first four letters of the bank's IFSC. Other banks print them beside a payment to an account here. */
    abstract public function bankCode(): string;

    /** Whether the bank prints only the start of a UPI ID. */
    public function shortensUpiIds(): bool
    {
        return false;
    }

    /** Finds who was paid, or who paid, in a description. */
    public function payee(string $narration): ?Payee
    {
        return null;
    }

    /** What the bank prints in an amount column with no amount. */
    protected function emptyAmount(): string
    {
        return '-';
    }

    protected function newestFirst(): bool
    {
        return false;
    }

    /** Whether the bank cuts descriptions after a fixed number of characters, even inside a word. */
    protected function cutsWords(): bool
    {
        return false;
    }

    /** Whether the bank wraps a description at whatever letter reaches the edge of the column, never at a space. */
    protected function breaksAnywhere(): bool
    {
        return false;
    }

    /** Finds the account number in the text at the start of the statement. */
    protected function accountNumberPattern(): string
    {
        return '/Account\s*(?:Number|No\.?)\s*:?\s*([\dX*]{5,14}\d{4})\b/i';
    }

    /**
     * Whether a description, without its spaces, has its end. When the last row of a page does not,
     * the rest is looked for around the footer and at the top of the next page.
     */
    protected function isComplete(string $compactNarration): bool
    {
        return true;
    }

    /** @param list<Word> $words */
    public function parse(array $words): ParsedStatement
    {
        $pages = [];

        foreach ($words as $word) {
            $pages[$word->page][] = $word;
        }

        $pages = array_map($this->lines(...), $pages);
        $hasHeader = array_any($pages, fn (array $lines) => $this->table($lines, null)[0] !== null);
        $found = [];
        $columns = $hasHeader ? null : $this->columnsFromRows(array_merge(...$pages));
        $loose = [];

        foreach ($pages as $lines) {
            [$columns, $body] = $this->table($lines, $columns);

            if ($columns !== null) {
                $rows = $this->pageRows($body, $columns);
                $loose[] = [array_key_last($found), $this->linesOutsideRows($body, $rows)];
                array_push($found, ...$rows);
                $loose[] = [array_key_last($found), $this->linesOutsideRows($body, $rows, below: true)];
            }
        }

        if ($columns === null) {
            throw new StatementException('The transaction table was not found. Check that this statement is from the bank you chose.');
        }

        if ($found === []) {
            throw new StatementException('No transactions were found in this statement.');
        }

        $found = array_map($this->separateReference(...), $found);
        $detailsRight = max(array_map(
            fn (array $row) => max([0, ...array_map(fn (Line $line) => $line->right(), $row['details'])]),
            $found,
        ));

        $longest = max(array_map(
            fn (array $row) => max([0, ...array_map(fn (Line $line) => mb_strlen($line->text()), $row['details'])]),
            $found,
        ));
        $join = fn (array $lines) => $this->cutsWords() ? $this->joinCut($lines, $longest) : $this->join($lines, $detailsRight);

        $found = $this->completeRows($found, $loose, $join);
        $rows = array_map(fn (array $row) => $this->row($row, $join($row['details'])), $found);

        return $this->oldestFirst(new ParsedStatement($rows, $this->accountNumber($words)));
    }

    /** The bank's usual order is used, unless the balances only add up the other way round. */
    private function oldestFirst(ParsedStatement $asPrinted): ParsedStatement
    {
        $reversed = new ParsedStatement(array_reverse($asPrinted->rows), $asPrinted->accountNumber);
        [$usual, $other] = $this->newestFirst() ? [$reversed, $asPrinted] : [$asPrinted, $reversed];

        return $usual->breaks() !== [] && $other->breaks() === [] ? $other : $usual;
    }

    /**
     * Groups a page's words into lines, top to bottom.
     *
     * @param  list<Word>  $words
     * @return list<Line>
     */
    private function lines(array $words): array
    {
        usort($words, fn (Word $a, Word $b) => $a->top <=> $b->top ?: $a->left <=> $b->left);
        $groups = [];

        foreach ($words as $word) {
            $last = array_key_last($groups);
            $tolerance = ($word->bottom - $word->top) * 0.3;

            if ($last !== null && abs($groups[$last][0]->top - $word->top) <= $tolerance) {
                $groups[$last][] = $word;
            } else {
                $groups[] = [$word];
            }
        }

        return array_map(fn (array $group) => new Line($group), $groups);
    }

    /**
     * Finds the table header on a page. A page without one continues the table of the page before.
     *
     * @param  list<Line>  $lines
     * @return array{?AmountColumns, list<Line>}
     */
    private function table(array $lines, ?AmountColumns $previous): array
    {
        foreach ($lines as $index => $line) {
            $columns = $this->amountHeaders()->locate($line);

            if ($columns === null) {
                continue;
            }

            // A header can wrap, such as "Ref No/Cheque" above "No".
            do {
                $index++;
            } while (isset($lines[$index]) && $lines[$index]->everyWordMatches($this->headerWord()));

            return [$columns, array_slice($lines, $index)];
        }

        return [$previous, $lines];
    }

    /**
     * Finds the columns from the rows, for a header that is a picture or otherwise not text. A row that shows
     * something in every column ends with the reference, money out, money in and balance, in that order.
     * Should a bank use another order, the balance check stops the statement from being confirmed.
     *
     * @param  list<Line>  $lines
     */
    private function columnsFromRows(array $lines): ?AmountColumns
    {
        $out = [];
        $in = [];
        $references = [];

        foreach ($lines as $line) {
            [$dates, , $rest] = $this->leadingDates($line->words);
            $cells = array_slice($rest, -3);

            if ($dates === [] || count($cells) < 3) {
                continue;
            }

            [$first, $second, $balance] = array_map(
                fn (Word $word) => $word->text === $this->emptyAmount() ? 'empty' : (preg_match(self::AMOUNT, $word->text) === 1 ? 'amount' : 'text'),
                $cells,
            );

            if ($balance !== 'amount' || ! in_array([$first, $second], [['amount', 'empty'], ['empty', 'amount']], true)) {
                continue;
            }

            $out[] = $cells[0]->centre();
            $in[] = $cells[1]->centre();
            $before = $rest[count($rest) - 4] ?? null;

            if ($before?->text === $this->emptyAmount()) {
                $references[] = $before;
            }
        }

        if ($out === []) {
            return null;
        }

        $outCentre = array_sum($out) / count($out);
        $inCentre = array_sum($in) / count($in);
        $reference = $references === [] ? null : [min(array_column($references, 'left')), max(array_column($references, 'right'))];

        return new AmountColumns(
            amountsLeft: max($reference[1] ?? 0.0, $outCentre - ($inCentre - $outCentre) * 0.6),
            out: $outCentre,
            in: $inCentre,
            reference: $reference,
        );
    }

    /**
     * @param  list<Line>  $lines
     * @return list<array{line: Line, columns: AmountColumns, dates: list<string>, out: ?string, in: ?string, balance: string, details: list<Line>}>
     */
    private function pageRows(array $lines, AmountColumns $columns): array
    {
        $rows = [];
        $blocks = [];

        foreach ($lines as $line) {
            $row = $this->startRow($line, $columns);

            if ($row !== null) {
                $rows[] = $row;
                $blocks[] = [];
            } else {
                $blocks[array_key_last($rows) ?? -1][] = $line;
            }
        }

        if ($rows === []) {
            return [];
        }

        $detailsLeft = max(array_column($rows, 'datesRight'));
        $amountsFrom = min(array_column($rows, 'amountsFrom'));
        $isDetail = fn (Line $line) => $line->left() > $detailsLeft && ! $line->reaches($amountsFrom);

        foreach ([-1, ...array_keys($rows)] as $index) {
            [$mine, $next] = $this->shareLines($rows[$index]['line'] ?? null, $blocks[$index] ?? [], $rows[$index + 1]['line'] ?? null, $isDetail);

            if ($index >= 0) {
                array_push($rows[$index]['details'], ...$mine);
            }

            if (isset($rows[$index + 1])) {
                array_unshift($rows[$index + 1]['details'], ...$next);
            }
        }

        return $rows;
    }

    /**
     * Decides which of the lines between two rows belong to the upper row and which to the lower one.
     * Rows are separated by the widest gap, whether the bank aligns dates to the top or the middle.
     *
     * @param  list<Line>  $between
     * @param  callable(Line): bool  $isDetail
     * @return array{list<Line>, list<Line>}
     */
    private function shareLines(?Line $upper, array $between, ?Line $lower, callable $isDetail): array
    {
        $sequence = [...($upper ? [$upper] : []), ...$between, ...($lower ? [$lower] : [])];
        $allowed = fn (Line $a, Line $b) => $b->top() - $a->top() <= self::MAX_LINE_GAP * $a->height();

        $attached = [];
        for ($i = 1; $upper && $i <= count($between) && $isDetail($sequence[$i]) && $allowed($sequence[$i - 1], $sequence[$i]); $i++) {
            $attached[] = $sequence[$i];
        }

        $fromBelow = [];
        for ($i = count($sequence) - 2; $lower && $i >= ($upper ? 1 : 0) && $isDetail($sequence[$i]) && $allowed($sequence[$i], $sequence[$i + 1]); $i--) {
            array_unshift($fromBelow, $sequence[$i]);
        }

        if (! $upper || ! $lower || count($attached) + count($fromBelow) <= count($between)) {
            return [$attached, $fromBelow];
        }

        // Every line touches both rows, so split at the widest gap. A tie goes to the upper row.
        $split = 0;
        $widest = 0.0;

        for ($i = 1; $i < count($sequence); $i++) {
            $gap = $sequence[$i]->top() - $sequence[$i - 1]->top();

            if ($gap >= $widest - 0.5) {
                $split = $i - 1;
                $widest = max($widest, $gap);
            }
        }

        return [array_slice($between, 0, $split), array_slice($between, $split)];
    }

    /** @return array{line: Line, columns: AmountColumns, dates: list<string>, datesRight: float, amountsFrom: float, out: ?string, in: ?string, balance: string, details: list<Line>}|null */
    private function startRow(Line $line, AmountColumns $columns): ?array
    {
        [$dates, $datesRight, $rest] = $this->leadingDates($line->words);

        if ($dates === []) {
            return null;
        }

        $isAmount = fn (string $text) => preg_match(self::AMOUNT, $text) === 1;

        // A description can stick out a little towards the amounts, so the first amount decides where it ends.
        $split = array_find_key($rest, fn (Word $word) => $word->centre() >= $columns->amountsLeft()
            && ($word->text === $this->emptyAmount() || $isAmount($word->text)));

        if ($split === null) {
            return null;
        }

        $details = array_slice($rest, 0, $split);
        $cells = $columns->read(
            array_slice($rest, $split),
            $isAmount,
            $this->emptyAmount(),
        );

        if ($cells === null) {
            return null;
        }

        return [
            'line' => $line,
            'columns' => $columns,
            'dates' => $dates,
            'datesRight' => $datesRight,
            'amountsFrom' => $rest[$split]->left,
            ...$cells,
            'details' => $details === [] ? [] : [new Line($details)],
        ];
    }

    /**
     * Reads the one or two dates a row starts with. A date can be several words, such as "05 Apr 2026".
     *
     * @param  list<Word>  $words
     * @return array{list<string>, float, list<Word>}
     */
    private function leadingDates(array $words): array
    {
        $size = substr_count($this->dateFormat(), ' ') + 1;
        $dates = [];
        $right = 0.0;

        while (count($dates) < 2 && count($words) >= $size) {
            $date = $this->date(implode(' ', array_column(array_slice($words, 0, $size), 'text')));

            if ($date === null) {
                break;
            }

            $dates[] = $date;
            $right = $words[$size - 1]->right;
            $words = array_slice($words, $size);
        }

        return [$dates, $right, $words];
    }

    private function date(string $text): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!'.$this->dateFormat(), $text);

        return $date !== false && $date->format($this->dateFormat()) === $text ? $date->format('Y-m-d') : null;
    }

    /** @param array<string, mixed> $row */
    private function row(array $row, string $narration): StatementRow
    {
        $out = $this->amount($row['out']);
        $in = $this->amount($row['in']);

        if (($out === null) === ($in === null)) {
            throw new StatementException("The amount of the transaction on {$row['dates'][0]} (page {$row['line']->words[0]->page}) could not be read.");
        }

        return new StatementRow(
            page: $row['line']->words[0]->page,
            date: $row['dates'][0],
            postDate: $row['dates'][1] ?? null,
            narration: $narration,
            reference: $row['reference'],
            upiNumber: $this->upiNumber(str_replace(' ', '', $narration)),
            payee: $this->payee($narration),
            direction: $out !== null ? Direction::Out : Direction::In,
            amount: $out ?? $in,
            balance: BigDecimal::of(str_replace(',', '', $row['balance'])),
        );
    }

    /**
     * Moves the words of the reference column out of a row's description lines.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function separateReference(array $row): array
    {
        $reference = '';
        $details = [];

        foreach ($row['details'] as $line) {
            $words = [];

            foreach ($line->words as $word) {
                if ($row['columns']->isReference($word)) {
                    $reference .= $word->text;
                } else {
                    $words[] = $word;
                }
            }

            if ($words !== []) {
                $details[] = new Line($words);
            }
        }

        return [...$row, 'details' => $details, 'reference' => in_array($reference, ['', '-'], true) ? null : $reference];
    }

    private function amount(?string $text): ?BigDecimal
    {
        $amount = $text === null ? null : BigDecimal::of(str_replace(',', '', $text));

        return $amount?->isZero() ? null : $amount;
    }

    /**
     * Joins wrapped lines. A line that fills the column was cut in the middle of a word, such as
     * "VP" and "A", so the next one follows without a space.
     *
     * @param  list<Line>  $lines
     */
    private function join(array $lines, float $columnRight): string
    {
        $text = '';

        foreach ($lines as $index => $line) {
            $previous = $lines[$index - 1] ?? null;
            // Where any letter can be the one that no longer fitted, it can be a wide one.
            $wasCut = $previous !== null
                && $columnRight - $previous->right() < $previous->characterWidth() * ($this->breaksAnywhere() ? 2 : 1);
            $text .= ($previous === null || $wasCut ? '' : ' ').$line->text();
        }

        return $text;
    }

    /**
     * Joins lines that were cut after a fixed number of characters. A shorter line lost a space at its
     * end, and an indented one starts with a space. Any other cut is in the middle of a word.
     *
     * @param  list<Line>  $lines
     */
    private function joinCut(array $lines, int $length): string
    {
        $text = '';
        $left = min([INF, ...array_map(fn (Line $line) => $line->left(), $lines)]);

        foreach ($lines as $index => $line) {
            $previous = $lines[$index - 1] ?? null;
            $isIndented = $line->left() - $left > $line->characterWidth() * 0.3;
            $hasSpace = $previous !== null && (mb_strlen($previous->text()) < $length || $isIndented);
            $text .= ($hasSpace ? ' ' : '').$line->text();
        }

        return $text;
    }

    /**
     * The lines of a page above its first row, or below its last one, that no row has claimed.
     *
     * @param  list<Line>  $lines
     * @param  list<array<string, mixed>>  $rows
     * @return list<Line>
     */
    private function linesOutsideRows(array $lines, array $rows, bool $below = false): array
    {
        if ($rows === []) {
            return $below ? [] : $lines;
        }

        $edge = $below ? $rows[array_key_last($rows)]['line']->top() : $rows[0]['line']->top();
        $claimed = array_merge(...array_column($rows, 'details'));

        return array_values(array_filter($lines, fn (Line $line) => ($below ? $line->top() > $edge : $line->top() < $edge)
            && ! in_array($line, $claimed, true)));
    }

    /**
     * Finds the missing end of a description that a page break or a footer cut off. Only a combination
     * of lines that completes it is used, so footer text can never slip in.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  list<array{?int, list<Line>}>  $loose  each with the number of the row before it
     * @param  callable(list<Line>): string  $join
     * @return list<array<string, mixed>>
     */
    private function completeRows(array $rows, array $loose, callable $join): array
    {
        $lefts = array_map(fn (Line $line) => $line->left(), array_merge(...array_column($rows, 'details')));

        if ($lefts === []) {
            return $rows;
        }

        $left = min($lefts);

        foreach ($rows as $index => $row) {
            if ($this->isComplete(str_replace(' ', '', $join($row['details'])))) {
                continue;
            }

            $candidates = [];

            foreach ($loose as [$rowBefore, $lines]) {
                if ($rowBefore === $index) {
                    array_push($candidates, ...array_filter(array_map(
                        fn (Line $line) => $this->detailsPart($line, $left, $row),
                        $lines,
                    )));
                }
            }

            $candidates = array_slice($candidates, 0, self::MAX_LOOSE_LINES);

            for ($choice = 1; $choice < 2 ** count($candidates); $choice++) {
                $chosen = array_values(array_filter($candidates, fn (int $bit) => ($choice >> $bit) & 1, ARRAY_FILTER_USE_KEY));

                if ($this->isComplete(str_replace(' ', '', $join([...$row['details'], ...$chosen])))) {
                    array_push($rows[$index]['details'], ...$chosen);
                    break;
                }
            }
        }

        return $rows;
    }

    /**
     * The part of a line that belongs to the description column, when footer text shares the line or is
     * printed over it. A footer in the same column has another text size.
     *
     * @param  array<string, mixed>  $row
     */
    private function detailsPart(Line $line, float $left, array $row): ?Line
    {
        $words = array_values(array_filter($line->words, fn (Word $word) => $word->left >= $left - 1
            && $word->right <= $row['amountsFrom']
            && abs(($word->bottom - $word->top) - $row['line']->height()) < 0.5
            && ! $row['columns']->isReference($word)));

        return $words !== [] && $words[0]->left - $left < $line->height() ? new Line($words) : null;
    }

    /**
     * The account number as printed, which can be partly hidden, such as XXXXXX0001.
     *
     * @param  list<Word>  $words
     */
    private function accountNumber(array $words): ?string
    {
        $text = implode(' ', array_column(array_slice($words, 0, 300), 'text'));

        return preg_match($this->accountNumberPattern(), $text, $match) ? $match[1] : null;
    }
}
