<?php

namespace Tests\Unit;

use App\Enums\Direction;
use App\Parsers\IndusIndParser;
use App\Parsers\ParsedStatement;
use App\Parsers\Word;
use PHPUnit\Framework\TestCase;

/**
 * The exact places where a real statement prints its words, with made-up text.
 */
class IndusIndLayoutTest extends TestCase
{
    /**
     * @param  list<array{float, float, string}>  $words  left edge, right edge, text
     * @return list<Word>
     */
    private function line(float $top, array $words, float $height = 12.2, int $page = 1): array
    {
        return array_map(fn (array $word) => new Word($page, $word[0], $top, $word[1], $top + $height, $word[2]), $words);
    }

    /**
     * @param  list<array{float, float, string}>  $details
     * @return list<Word>
     */
    private function row(float $top, string $day, array $details, string $out, string $in, string $balance): array
    {
        return $this->line($top, [
            [59.6, 70.4, $day], [72.7, 88.3, 'Apr'], [90.6, 112.2, '2026'], ...$details, [255.9, 304.7, 'S1000000'.substr($day, 1)],
            [376.6, 394.9, $out], [450.3, 468.5, $in], [504.2, 527.9, $balance],
        ]);
    }

    /** @param list<Word> $rows */
    private function parse(array $rows): ParsedStatement
    {
        return (new IndusIndParser)->parse([
            ...$this->line(46.9, [[52.5, 91.8, 'Account'], [94.6, 144.7, 'Statement']], 14.3),
            ...$this->line(61.8, [[52.5, 117.3, '100000000001']]),
            ...$this->line(389, [[80.8, 114.5, 'Account'], [116.9, 130.8, 'No.'], [175.1, 208.8, 'Account'], [211.2, 231.5, 'Type'], [282.5, 319.3, 'Currency'], [372.1, 389.3, 'Lien'], [391.6, 424.7, 'Amount']]),
            ...$this->line(416.9, [[73.4, 138.2, '100000000001'], [162.5, 197.4, 'SAMPLE'], [199.7, 244.2, 'SAVINGS'], [293.4, 308.4, 'INR'], [389.3, 407.6, '0.00']]),
            ...$this->line(389, [[472.5, 505.2, 'Balance']]),
            ...$this->line(416.9, [[484.1, 507.8, '92.00']]),
            ...$this->line(560.3, [[59.6, 79.3, 'Date'], [133.2, 177.3, 'Particulars'], [255.9, 272.5, 'Chq'], [274.9, 303.4, 'No/Ref'], [305.7, 317.5, 'No'], [345.6, 394.9, 'Withdrawal'], [436.7, 468.5, 'Deposit'], [495.1, 527.9, 'Balance']]),
            ...$rows,
            ...$this->line(774.5, [[51, 65.1, 'This'], [67, 72.4, 'is'], [74.3, 78.3, 'a'], [80.2, 112.2, 'computer'], [114.1, 148.4, 'generated'], [150.3, 184.4, 'statement']], 10.3),
        ]);
    }

    public function test_it_reads_the_rows_oldest_first(): void
    {
        $statement = $this->parse([
            ...$this->row(588.2, '09', [[133.2, 242.9, 'UPI/400000000002/DR/SAM']], '8.00', '0.00', '92.00'),
            ...$this->line(601, [[133.2, 231.9, 'PLE/TEST/sampleshop@upi']]),
            ...$this->row(628.9, '08', [[133.2, 147.8, 'UPI'], [150.1, 188.6, 'CreditAdj'], [190.9, 194.7, '-'], [197, 245.6, '400000000']], '0.00', '5.00', '100.00'),
            ...$this->line(641.7, [[133.2, 149.4, '001']]),
            ...$this->row(669.6, '07', [[133.2, 245.7, '100000000001:Int.Pd:01-0']], '0.00', '1.00', '95.00'),
            ...$this->line(682.5, [[133.2, 164.1, '1-2026'], [166.4, 174.5, 'to'], [176.8, 227.7, '31-03-2026']]),
            // The next letter was too wide for the space that was left, so this line ends early.
            ...$this->row(710.3, '06', [[133.2, 239, 'UPI/400000000001/DR/SA']], '5.00', '0.00', '94.00'),
            ...$this->line(723.2, [[133.2, 217.8, 'MPLE/TEST/a.sample@bank']]),
        ]);
        [$payment, $interest, $reversal, $latest] = $statement->rows;

        $this->assertSame('100000000001', $statement->accountNumber);
        $this->assertSame([], $statement->breaks());
        $this->assertSame(['99.00', '92.00'], [(string) $statement->openingBalance(), (string) $statement->closingBalance()]);

        $this->assertSame(['2026-04-06', Direction::Out, '5.00'], [$payment->date, $payment->direction, (string) $payment->amount]);
        $this->assertSame('UPI/400000000001/DR/SAMPLE/TEST/a.sample@bank', $payment->narration);
        $this->assertSame(['400000000001', 'S10000006'], [$payment->upiNumber, $payment->reference]);
        $this->assertSame(['SAMPLE', 'sample|a.sample@bank'], [$payment->payee->name, $payment->payee->key]);

        $this->assertSame('100000000001:Int.Pd:01-01-2026 to 31-03-2026', $interest->narration);
        $this->assertSame([Direction::In, null, null], [$interest->direction, $interest->upiNumber, $interest->payee]);

        $this->assertSame('UPI CreditAdj - 400000000001', $reversal->narration);
        $this->assertSame([Direction::In, '400000000001'], [$reversal->direction, $reversal->upiNumber]);

        $this->assertSame('UPI/400000000002/DR/SAMPLE/TEST/sampleshop@upi', $latest->narration);
    }

    public function test_a_description_cut_by_the_end_of_the_page_is_completed(): void
    {
        $statement = $this->parse([
            ...$this->row(710.3, '06', [[133.2, 245, 'UPI/400000000001/DR/SAM']], '5.00', '0.00', '94.00'),
            ...$this->line(60, [[133.2, 217.8, 'PLE/TEST/a.sample@bank']], page: 2),
        ]);

        $this->assertSame('UPI/400000000001/DR/SAMPLE/TEST/a.sample@bank', $statement->rows[0]->narration);
    }

    public function test_a_statement_printed_oldest_first_is_read_too(): void
    {
        $statement = $this->parse([
            ...$this->row(588.2, '06', [[133.2, 160, 'CHARGES']], '5.00', '0.00', '95.00'),
            ...$this->row(628.9, '07', [[133.2, 160, 'CHARGES']], '8.00', '0.00', '87.00'),
        ]);

        $this->assertSame(['2026-04-06', '2026-04-07'], array_column($statement->rows, 'date'));
        $this->assertSame([], $statement->breaks());
    }
}
