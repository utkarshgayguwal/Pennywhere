<?php

namespace Tests\Feature\Imports;

use App\Exceptions\StatementException;
use App\Exceptions\WrongPdfPasswordException;
use App\Services\Imports\PdfTextReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Tests\Support\StatementPdf;
use Tests\TestCase;

class PdfTextReaderTest extends TestCase
{
    /** @return list<string> */
    private function read(string $pdf, ?string $password = null): array
    {
        $file = UploadedFile::fake()->createWithContent('statement.pdf', $pdf);

        return array_column(app(PdfTextReader::class)->read($file->getPathname(), $password), 'text');
    }

    private function sample(): string
    {
        return StatementPdf::sbi([['01/04/2026', '01/04/2026', 'A & B <SHOP>', '10.00', null, '90.00']]);
    }

    public function test_it_reads_words_and_their_special_characters(): void
    {
        $this->assertContains('<SHOP>', $this->read($this->sample()));
    }

    public function test_it_opens_a_locked_pdf_with_the_right_password_only(): void
    {
        $locked = StatementPdf::lock($this->sample(), 's3cret pass');

        $this->assertContains('<SHOP>', $this->read($locked, 's3cret pass'));

        foreach (['wrong', null] as $password) {
            try {
                $this->read($locked, $password);
                $this->fail('The PDF opened without its password.');
            } catch (WrongPdfPasswordException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_the_password_is_never_a_command_argument(): void
    {
        Process::fake(['*' => Process::result('<page ><word xMin="1" yMin="1" xMax="2" yMax="2">Hi</word>')]);

        $this->read('irrelevant', 's3cret');

        Process::assertRan(fn (PendingProcess $process) => ! str_contains(implode(' ', $process->command), 's3cret'));
        Process::assertDidntRun(fn (PendingProcess $process) => str_contains(implode(' ', $process->command), 's3cret'));
    }

    public function test_a_broken_file_is_refused(): void
    {
        $this->expectException(StatementException::class);
        $this->read('not a pdf');
    }
}
