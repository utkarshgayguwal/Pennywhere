<?php

namespace Tests\Unit;

use App\Enums\Direction;
use App\Exceptions\StatementException;
use App\Parsers\ParsedStatement;
use App\Parsers\SbiParser;
use App\Parsers\Word;
use PHPUnit\Framework\TestCase;

/**
 * The exact places where a real statement prints its words, with made-up text. "Balance" is the only
 * heading of its table that is text.
 */
class SbiLayoutTest extends TestCase
{
    /**
     * @param  list<array{float, float, string}>  $words  left edge, right edge, text
     * @return list<Word>
     */
    private function line(float $top, array $words, float $height = 7.4): array
    {
        return array_map(fn (array $word) => new Word(1, $word[0], $top, $word[1], $top + $height, $word[2]), $words);
    }

    /** @param array<int, list<Word>> $lines */
    private function parse(array ...$lines): ParsedStatement
    {
        return (new SbiParser)->parse([
            ...$this->line(276, [[348, 384, 'Account'], [387, 422, 'Number'], [442, 445, ':'], [451, 512, '00000012345']], 9.3),
            ...$this->line(536, [[514, 551, 'Balance']], 9.3),
            ...array_merge(...$lines),
            ...$this->line(751.1, [[269, 292, 'Page'], [295, 309, 'no.'], [313, 319, '1']], 9.3),
        ]);
    }

    /** @return list<Word> */
    private function deposit(): array
    {
        return [
            ...$this->line(566.9, [[138, 154, 'DEP'], [157, 172, 'TFR']]),
            ...$this->line(574, [[28, 68, '01/04/2026'], [82, 122, '01/04/2026'], [304, 306, '-'], [366, 369, '-'], [435, 460, '500.00'], [512, 548, '10,500.00']]),
            ...$this->line(576.2, [[138, 263, 'NEFT*TEST0000001*TESTN000001']]),
            ...$this->line(585.5, [[138, 199, '000001*SAMPLE'], [202, 230, 'TRADERS']]),
        ];
    }

    /** @return list<Word> */
    private function withdrawal(string $reference = '-'): array
    {
        return [
            ...$this->line(598.6, [[138, 156, 'WDL'], [158, 174, 'TFR']]),
            ...$this->line(605.7, [[28, 68, '02/04/2026'], [82, 122, '03/04/2026'], [304, 306, $reference], [352, 383, '1,200.00'], [446, 449, '-'], [514, 548, '9,300.00']]),
            ...$this->line(607.9, [[138, 245, 'UPI/DR/400000000001/SAMPLE']]),
            ...$this->line(617.2, [[138, 228, 'S/TEST/sampleshop/UPI']]),
            ...$this->line(626.5, [[138, 196, '0000000000001'], [198, 208, 'AT'], [210, 233, '00001']]),
            ...$this->line(635.8, [[138, 181, 'SAMPLE'], [186, 242, 'BRANCH']]),
        ];
    }

    public function test_it_reads_a_table_whose_header_is_not_text(): void
    {
        $statement = $this->parse($this->deposit(), $this->withdrawal());
        [$deposit, $withdrawal] = $statement->rows;

        $this->assertSame('00000012345', $statement->accountNumber);
        $this->assertCount(2, $statement->rows);

        $this->assertSame([Direction::In, '500.00', '10500.00'], [$deposit->direction, (string) $deposit->amount, (string) $deposit->balance]);
        $this->assertSame('DEP TFR NEFT*TEST0000001*TESTN000001000001*SAMPLE TRADERS', $deposit->narration);
        $this->assertNull($deposit->reference);

        $this->assertSame([Direction::Out, '1200.00', '9300.00'], [$withdrawal->direction, (string) $withdrawal->amount, (string) $withdrawal->balance]);
        $this->assertSame(['2026-04-02', '2026-04-03'], [$withdrawal->date, $withdrawal->postDate]);
        $this->assertSame('WDL TFR UPI/DR/400000000001/SAMPLE S/TEST/sampleshop/UPI 0000000000001 AT 00001 SAMPLE BRANCH', $withdrawal->narration);
        $this->assertSame('400000000001', $withdrawal->upiNumber);
    }

    public function test_a_filled_reference_column_stays_out_of_the_description(): void
    {
        [, $withdrawal] = $this->parse($this->deposit(), $this->withdrawal(reference: '000123'))->rows;

        $this->assertSame('000123', $withdrawal->reference);
        $this->assertStringNotContainsString('000123', $withdrawal->narration);
    }

    public function test_a_upi_refund_has_its_number(): void
    {
        [, $refund] = $this->parse(
            $this->deposit(),
            $this->line(598.6, [[138, 154, 'DEP'], [157, 172, 'TFR']]),
            $this->line(605.7, [[28, 68, '02/04/2026'], [82, 122, '02/04/2026'], [304, 306, '-'], [366, 369, '-'], [435, 460, '100.00'], [512, 548, '10,600.00']]),
            $this->line(607.9, [[138, 239, 'UPI/REF/400000000001/CR']]),
        )->rows;

        $this->assertSame('400000000001', $refund->upiNumber);
        $this->assertNull($refund->payee);
    }

    public function test_text_without_rows_is_still_not_a_table(): void
    {
        $this->expectException(StatementException::class);
        $this->expectExceptionMessage('transaction table was not found');

        $this->parse($this->line(600, [[28, 68, '01/04/2026'], [138, 200, 'Sample'], [512, 548, '10.00']]));
    }
}
