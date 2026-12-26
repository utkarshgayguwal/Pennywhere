<?php

namespace Tests\Feature\Imports;

use App\Enums\Direction;
use App\Exceptions\StatementException;
use App\Parsers\ParsedStatement;
use App\Parsers\SbiParser;
use App\Parsers\Word;
use App\Services\Imports\PdfTextReader;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\StatementPdf;
use Tests\TestCase;

class SbiParserTest extends TestCase
{
    private const string LUNCH = 'WDL TFR UPI/DR/400000000001/SAMPLE CAFE/YESB/samplecafe@ok/UPI 0099999999999 AT 01234 SAMPLE TOWN';

    private const string SALARY = 'DEP TFR NEFT*ABCD0001234*N400000000002*SAMPLE EMPLOYER PRIVATE LIMITED';

    private function parse(string $pdf): ParsedStatement
    {
        $file = UploadedFile::fake()->createWithContent('statement.pdf', $pdf);

        return (new SbiParser)->parse(app(PdfTextReader::class)->read($file->getPathname()));
    }

    /** @return list<array{string, string, string, ?string, ?string, string}> */
    private function rows(): array
    {
        return [
            ['01/04/2026', '02/04/2026', self::LUNCH, '1,250.50', null, '8,749.50'],
            ['03/04/2026', '03/04/2026', self::SALARY, null, '1,50,000.00', '1,58,749.50'],
            ['04/04/2026', '04/04/2026', 'ATM CASH 1234', '2,000.00', null, '1,56,749.50'],
            ['04/04/2026', '04/04/2026', 'ATM CASH 1234', '2,000.00', null, '1,54,749.50'],
        ];
    }

    #[TestWith([false, 20])]
    #[TestWith([true, 20])]
    #[TestWith([false, 2])]
    #[TestWith([true, 1])]
    public function test_it_reads_every_row(bool $centred, int $rowsPerPage): void
    {
        $statement = $this->parse(StatementPdf::sbi($this->rows(), rowsPerPage: $rowsPerPage, centred: $centred));
        [$lunch, $salary] = $statement->rows;

        $this->assertCount(4, $statement->rows);
        $this->assertSame(['2026-04-01', '2026-04-02'], [$lunch->date, $lunch->postDate]);
        $this->assertSame([Direction::Out, '1250.50', '8749.50'], [$lunch->direction, (string) $lunch->amount, (string) $lunch->balance]);
        $this->assertSame([Direction::In, '150000.00'], [$salary->direction, (string) $salary->amount]);
        $this->assertSame('400000000001', $lunch->upiNumber);
        $this->assertSame(['SAMPLE CAFE', 'samplecafe|samplecafe@ok'], [$lunch->payee->name, $lunch->payee->key]);
        $this->assertNull($salary->payee);
        $this->assertSame(str_replace(' ', '', self::LUNCH), str_replace(' ', '', $lunch->narration));
        $this->assertSame(str_replace(' ', '', self::SALARY), str_replace(' ', '', $salary->narration));
        $this->assertSame('ATM CASH 1234', $statement->rows[2]->narration);

        $this->assertSame('10000.00', (string) $statement->openingBalance());
        $this->assertSame('154749.50', (string) $statement->closingBalance());
        $this->assertSame([], $statement->breaks());
        $this->assertSame('00000012345', $statement->accountNumber);
    }

    public function test_a_word_cut_at_the_edge_of_the_column_is_repaired(): void
    {
        $details = 'WDL TFR UPI/DR/400000000001/SAMPLE STORE/ABCDEFGHIJKLMNOPQRSTUVWXYZABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $row = $this->parse(StatementPdf::sbi([['01/04/2026', '01/04/2026', $details, '1.00', null, '9.00']]))->rows[0];

        $this->assertStringContainsString('ABCDEFGHIJKLMNOPQRSTUVWXYZABCDEFGHIJKLMNOPQRSTUVWXYZ', $row->narration);
    }

    public function test_a_missing_row_shows_up_as_a_break(): void
    {
        $rows = $this->rows();
        unset($rows[1]);

        $statement = $this->parse(StatementPdf::sbi(array_values($rows)));

        $this->assertSame([['date' => '2026-04-04', 'page' => 1, 'expected' => '6749.50', 'actual' => '156749.50']], $statement->breaks());
        $this->assertSame('150000.00', (string) $statement->difference());
    }

    public function test_a_negative_balance_is_read(): void
    {
        $statement = $this->parse(StatementPdf::sbi([['01/04/2026', '01/04/2026', 'CHARGES', '100.00', null, '-50.00']]));

        $this->assertSame('50.00', (string) $statement->openingBalance());
    }

    public function test_a_pdf_that_is_not_a_statement_is_refused(): void
    {
        $this->expectException(StatementException::class);
        $this->expectExceptionMessage('transaction table was not found');

        (new SbiParser)->parse([new Word(1, 10, 10, 20, 20, 'Hello')]);
    }
}
