<?php

namespace Tests\Unit;

use App\Parsers\AirtelParser;
use App\Parsers\StatementRow;
use App\Parsers\Word;
use PHPUnit\Framework\TestCase;

/**
 * The exact places where a real statement prints its words, with made-up text.
 */
class AirtelLayoutTest extends TestCase
{
    /**
     * @param  array<int, array{float, float}>  $words  the text of each word => its left and right edge
     * @return list<Word>
     */
    private function line(float $top, array $words, float $height = 8.1): array
    {
        return array_map(fn (array $word) => new Word(1, $word[0], $top, $word[1], $top + $height, $word[2]), $words);
    }

    /** @return list<Word> */
    private function rowStart(float $top, string $date, string $balance): array
    {
        return $this->line($top, [
            [51, 93, $date], [104.1, 183.1, 'FT100000000000001'], [208.7, 252.2, 'PAYMENT'], [254.5, 281, 'MADE'], [283.2, 299.2, 'VIA'],
            [301.5, 316, 'UPI'], [318.2, 330.2, 'TO'], [332.5, 344, 'VP'], [376.2, 401, '10.00'], [439, 442, '-'], [501.8, 526.5, $balance],
        ]);
    }

    /**
     * @param  list<Word>  $words
     * @return list<StatementRow>
     */
    private function parse(array ...$words): array
    {
        $header = $this->line(119.8, [
            [51, 72, 'Date'], [104, 158, 'Transaction'], [161, 173, 'ID'], [209, 259, 'Particulars'],
            [376, 401, 'Debit'], [439, 468, 'Credit'], [502, 537, 'Balance'],
        ]);

        return (new AirtelParser)->parse([...$header, ...array_merge(...$words)])->rows;
    }

    public function test_a_letter_that_sticks_out_towards_the_amounts_stays_in_the_description(): void
    {
        $rows = $this->parse(
            $this->rowStart(362.1, '01-04-2026', '90.00'),
            $this->line(371.1, [[208.7, 215.2, 'A'], [217.5, 303.3, 'sample-abc@upi'], [305.5, 345, 'AGAINST'], [347.2, 353.2, 'R']]),
            $this->line(380.1, [[208.7, 221.2, 'RN'], [223.5, 277.5, '400000000001']]),
            $this->rowStart(414.6, '02-04-2026', '80.00'),
        );

        $this->assertSame('PAYMENT MADE VIA UPI TO VPA sample-abc@upi AGAINST RRN 400000000001', $rows[0]->narration);
        $this->assertSame('400000000001', $rows[0]->upiNumber);
    }

    public function test_a_footer_printed_over_the_last_row_is_kept_out_of_its_description(): void
    {
        $rows = $this->parse(
            $this->rowStart(737.4, '01-04-2026', '90.00'),
            $this->line(743.3, [[51, 73.5, 'Sample'], [75.7, 113.2, 'Payments'], [115.5, 136, 'Bank'], [138.2, 154.5, 'Ltd.']]),
            $this->line(746.4, [[208.7, 215.2, 'A'], [217.5, 309.5, 'paytm.x1ab2c3@pty'], [311.8, 345.8, 'AGAINS']]),
            $this->line(754.0, [[51, 77, 'Registered'], [183, 204, 'Example'], [205, 220, 'Road,'], [221, 238, 'Sample'], [239, 253, 'Town,'], [345, 414, 'U00000XX0000XXX000000']], 5.4),
            $this->line(755.4, [[208.7, 213.7, 'T'], [216, 235, 'RRN'], [237.2, 291, '400000000001']]),
            $this->line(780.7, [[158, 227, 'www.example.com'], [231, 245, 'Email'], [255, 309, 'help@example.com']], 5.4),
        );

        $this->assertSame('PAYMENT MADE VIA UPI TO VPA paytm.x1ab2c3@pty AGAINST RRN 400000000001', $rows[0]->narration);
        $this->assertSame('paytm.x1ab2c3@pty', $rows[0]->payee->name);
    }
}
