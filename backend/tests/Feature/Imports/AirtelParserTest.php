<?php

namespace Tests\Feature\Imports;

use App\Enums\Direction;
use App\Enums\MerchantKind;
use App\Parsers\AirtelParser;
use App\Parsers\ParsedStatement;
use App\Services\Imports\PdfTextReader;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\StatementPdf;
use Tests\TestCase;

class AirtelParserTest extends TestCase
{
    private const array ROWS = [
        ['01-04-2026', 'PAYMENT RECEIVED FOR FIRST LOAD IN CKYC FLOW', 'TXN1000000001', null, '5,000.00', '5,000.00'],
        ['02-04-2026', 'PAYMENT MADE VIA UPI TO VPA paytmqr2810050501sample@ptys AGAINST RRN 400000000001', 'TXN1000000002', '1,250.50', null, '3,749.50'],
        ['03-04-2026', 'PAYMENT RECEIVED VIA UPI FROM VPA 9000000000@okbank FROM RRN 400000000002', 'TXN1000000003', null, '1,00,000.00', '1,03,749.50'],
    ];

    /** @param list<array{string, string, string, ?string, ?string, string}> $rows */
    private function parse(array $rows, int $rowsPerPage = 20, bool $idFirst = false, ?string $cutLastRow = null): ParsedStatement
    {
        $pdf = StatementPdf::airtel($rows, rowsPerPage: $rowsPerPage, idFirst: $idFirst, cutLastRow: $cutLastRow);
        $file = UploadedFile::fake()->createWithContent('statement.pdf', $pdf);

        return (new AirtelParser)->parse(app(PdfTextReader::class)->read($file->getPathname()));
    }

    #[TestWith([20, false])]
    #[TestWith([20, true])]
    #[TestWith([2, false])]
    #[TestWith([1, true])]
    public function test_it_reads_every_row(int $rowsPerPage, bool $idFirst): void
    {
        $statement = $this->parse(self::ROWS, $rowsPerPage, $idFirst);

        $this->assertCount(3, $statement->rows);
        $this->assertSame([], $statement->breaks());
        $this->assertSame('0.00', (string) $statement->openingBalance());
        $this->assertSame('9000000001', $statement->accountNumber);

        foreach ($statement->rows as $index => $row) {
            $this->assertSame(self::ROWS[$index][1], $row->narration);
            $this->assertSame(self::ROWS[$index][2], $row->reference);
        }

        [$load, $paid, $received] = $statement->rows;
        $this->assertNull($load->payee);
        $this->assertSame(['paytmqr2810050501sample@ptys', MerchantKind::Shop], [$paid->payee->name, $paid->payee->kind]);
        $this->assertSame(['9000000000@okbank', MerchantKind::Person], [$received->payee->name, $received->payee->kind]);
        $this->assertSame(['2026-04-01', null, null], [$load->date, $load->postDate, $load->upiNumber]);
        $this->assertSame([Direction::Out, '1250.50', '400000000001'], [$paid->direction, (string) $paid->amount, $paid->upiNumber]);
        $this->assertSame([Direction::In, '100000.00', '400000000002'], [$received->direction, (string) $received->amount, $received->upiNumber]);
    }

    #[TestWith(['footer'])]
    #[TestWith(['page'])]
    public function test_a_description_cut_off_at_the_end_of_a_page_is_completed(string $cut): void
    {
        // Only a UPI description has a known end, its RRN.
        $rows = [...array_slice(self::ROWS, 1), ['04-04-2026', 'PAYMENT RECEIVED', 'TXN1000000004', null, '1.00', '1,03,750.50']];
        $statement = $this->parse($rows, rowsPerPage: 1, cutLastRow: $cut);

        $this->assertSame(array_column($rows, 1), array_column($statement->rows, 'narration'));
        $this->assertSame([], $statement->breaks());
    }

    public function test_a_row_hidden_at_the_end_of_a_page_shows_up_as_a_break(): void
    {
        $statement = $this->parse([self::ROWS[0], self::ROWS[2]], rowsPerPage: 1);

        $this->assertCount(1, $statement->breaks());
        $this->assertSame(2, $statement->breaks()[0]['page']);
    }
}
