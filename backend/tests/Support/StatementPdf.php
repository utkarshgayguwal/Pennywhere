<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;

/**
 * Draws made-up statements as real PDFs, so tests never need a real one.
 */
class StatementPdf
{
    private const float FONT_SIZE = 7;

    private const float CHARACTER_WIDTH = 4.2;

    private const float LINE_HEIGHT = 9;

    private const float ROW_GAP = 5;

    private const int DETAILS_CHARACTERS = 44;

    /** @var list<string> */
    private array $pages = [];

    private string $page = '';

    /**
     * An SBI statement. Each row is [value date, post date, details, debit, credit, balance].
     *
     * @param  list<array{string, string, string, ?string, ?string, string}>  $rows
     */
    public static function sbi(array $rows, string $account = '00000012345', int $rowsPerPage = 20, bool $centred = false): string
    {
        $pdf = new self;

        foreach (array_chunk($rows, $rowsPerPage) as $index => $chunk) {
            $y = 40.0;

            if ($index === 0) {
                $pdf->text(20, $y, 'STATEMENT OF ACCOUNT');
                $pdf->text(20, $y + 12, "Account Number : {$account}");
                $pdf->text(20, $y + 24, 'Clear Balance : 99,999.00CR');
                $y += 50;
            }

            $y = $pdf->sbiHeader($y);

            foreach ($chunk as $row) {
                $y = $pdf->sbiRow($y, $row, $centred);
            }

            $pdf->text(20, 800, 'Please do not share your ATM, Debit card or PIN details with anyone. Page '.($index + 1));
            $pdf->finishPage();
        }

        return $pdf->build();
    }

    /**
     * An Airtel Payments Bank statement. Each row is [date, particulars, transaction id, debit, credit, balance].
     * The table header is only on the first page, and a footer sits close under the last row of each page.
     * With $cutLastRow, the end of each page's last description is under the "footer" or on the next "page".
     *
     * @param  list<array{string, string, string, ?string, ?string, string}>  $rows
     */
    public static function airtel(array $rows, string $account = '9000000001', int $rowsPerPage = 20, bool $idFirst = false, ?string $cutLastRow = null): string
    {
        $pdf = new self;
        [$detailsLeft, $idLeft] = $idFirst ? [190, 80] : [80, 300];
        $carried = [];

        foreach (array_chunk($rows, $rowsPerPage) as $index => $chunk) {
            $pdf->text(20, 40, 'Airtel Payments Bank');
            $pdf->text(20, 52, 'Customer Name : ASHA SAMPLE');
            $y = 90.0;

            if ($index === 0) {
                $pdf->text(20, 64, "Account Number : {$account}");
                $pdf->text(20, $y, 'Date');
                $pdf->text($detailsLeft, $y, 'Particulars');
                $pdf->text($idLeft, $y, 'Transaction ID');
                $pdf->text(425, $y, 'Debit');
                $pdf->text(480, $y, 'Credit');
                $pdf->text(545, $y, 'Balance');
                $y += self::LINE_HEIGHT + self::ROW_GAP;
            }

            foreach ($carried as $number => $line) {
                $pdf->text($detailsLeft, $y - 30 + $number * self::LINE_HEIGHT, $line);
            }

            $carried = [];

            foreach ($chunk as $position => [$date, $particulars, $id, $debit, $credit, $balance]) {
                $pdf->text(20, $y, $date);
                $pdf->text($idLeft, $y, $id);
                $pdf->rightText(455, $y, $debit ?? '-');
                $pdf->rightText(515, $y, $credit ?? '-');
                $pdf->rightText(580, $y, $balance);
                $lines = str_split($particulars, 26);

                if ($cutLastRow !== null && $position === count($chunk) - 1) {
                    $carried = array_splice($lines, 1);
                }

                foreach ($lines as $number => $line) {
                    $pdf->text($detailsLeft, $y + $number * self::LINE_HEIGHT, $line);
                }

                $y += count($lines) * self::LINE_HEIGHT + self::ROW_GAP;
            }

            if ($cutLastRow === 'footer') {
                foreach ($carried as $number => $line) {
                    $pdf->text(20, $y - self::ROW_GAP + $number * self::LINE_HEIGHT, 'Footer');
                    $pdf->text($detailsLeft, $y - self::ROW_GAP + $number * self::LINE_HEIGHT, $line);
                }

                $y += count($carried) * self::LINE_HEIGHT;
                $carried = [];
            }

            $pdf->text(20, $y - self::ROW_GAP, 'This is a computer generated statement and needs no signature.');
            $pdf->finishPage();
        }

        return $pdf->build();
    }

    /**
     * An IndusInd Bank statement. Each row is [date, particulars, reference, withdrawal, deposit, balance].
     *
     * @param  list<array{string, string, string, string, string, string}>  $rows
     */
    public static function indusind(array $rows, string $account = '100000000001', int $rowsPerPage = 15): string
    {
        $pdf = new self;

        foreach (array_chunk($rows, $rowsPerPage) as $index => $chunk) {
            $y = 60.0;

            if ($index === 0) {
                $pdf->text(50, 40, 'Account Statement');
                $pdf->text(50, 52, $account);

                foreach ([80 => 'Account No.', 170 => 'Account Type', 280 => 'Currency', 370 => 'Lien Amount', 470 => 'Balance'] as $x => $heading) {
                    $pdf->text($x, 90, $heading);
                }

                foreach ([73 => $account, 170 => 'SAVINGS', 280 => 'INR', 370 => '0.00', 470 => '9,999.00'] as $x => $value) {
                    $pdf->text($x, 110, $value);
                }

                foreach ([50 => 'Date', 125 => 'Particulars', 255 => 'Chq No/Ref No', 345 => 'Withdrawal', 435 => 'Deposit', 495 => 'Balance'] as $x => $heading) {
                    $pdf->text($x, 150, $heading);
                }

                $y = 175.0;
            }

            foreach ($chunk as [$date, $particulars, $reference, $withdrawal, $deposit, $balance]) {
                $lines = str_split($particulars, 26);
                $pdf->text(50, $y, $date);
                $pdf->text(255, $y, $reference);
                $pdf->rightText(395, $y, $withdrawal);
                $pdf->rightText(468, $y, $deposit);
                $pdf->rightText(528, $y, $balance);

                foreach ($lines as $number => $line) {
                    $pdf->text(125, $y + $number * self::LINE_HEIGHT, $line);
                }

                $y += count($lines) * self::LINE_HEIGHT + 2 * self::ROW_GAP;
            }

            $pdf->text(50, 790, 'This is a computer generated statement and needs no signature.');
            $pdf->finishPage();
        }

        return $pdf->build();
    }

    /** Locks a PDF the way banks do. */
    public static function lock(string $pdf, string $password): string
    {
        $file = UploadedFile::fake()->createWithContent('plain.pdf', $pdf);

        return Process::run(['qpdf', '--encrypt', $password, 'owner', '256', '--', $file->getPathname(), '-'])->throw()->output();
    }

    private function sbiHeader(float $y): float
    {
        $this->text(20, $y, 'Value Date');
        $this->text(80, $y, 'Post Date');
        $this->text(140, $y, 'Details');
        $this->text(335, $y, 'Ref No/Cheque');
        $this->text(335, $y + self::LINE_HEIGHT, 'No');
        $this->text(425, $y, 'Debit');
        $this->text(480, $y, 'Credit');
        $this->text(545, $y, 'Balance');

        return $y + self::LINE_HEIGHT * 2 + self::ROW_GAP;
    }

    /** @param array{string, string, string, ?string, ?string, string} $row */
    private function sbiRow(float $y, array $row, bool $centred): float
    {
        [$valueDate, $postDate, $details, $debit, $credit, $balance] = $row;
        $lines = self::wrap($details, self::DETAILS_CHARACTERS);
        $middle = $centred ? $y + (count($lines) - 1) * self::LINE_HEIGHT / 2 : $y;

        $this->text(20, $middle, $valueDate);
        $this->text(80, $middle, $postDate);
        $this->rightText(455, $middle, $debit ?? '-');
        $this->rightText(515, $middle, $credit ?? '-');
        $this->rightText(580, $middle, $balance);

        foreach ($lines as $index => $line) {
            $this->text(140, $y + $index * self::LINE_HEIGHT, $line);
        }

        return $y + count($lines) * self::LINE_HEIGHT + self::ROW_GAP;
    }

    /**
     * Wraps at spaces, and in the middle of a word that is too long for the column.
     *
     * @return list<string>
     */
    private static function wrap(string $text, int $width): array
    {
        return explode("\n", wordwrap($text, $width, "\n", true));
    }

    private function rightText(float $right, float $y, string $text): void
    {
        $this->text($right - strlen($text) * self::CHARACTER_WIDTH, $y, $text);
    }

    private function text(float $x, float $y, string $text): void
    {
        $escaped = addcslashes($text, '()\\');
        $this->page .= sprintf("BT /F1 %F Tf %F %F Td (%s) Tj ET\n", self::FONT_SIZE, $x, 842 - $y, $escaped);
    }

    private function finishPage(): void
    {
        $this->pages[] = $this->page;
        $this->page = '';
    }

    private function build(): string
    {
        $objects = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>'];
        $kids = [];

        foreach ($this->pages as $index => $content) {
            $number = 4 + $index * 2;
            $kids[] = "{$number} 0 R";
            $objects[$number] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.($number + 1).' 0 R >>';
            $objects[$number + 1] = '<< /Length '.strlen($content)." >>\nstream\n{$content}endstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = '';

        foreach ($objects as $number => $body) {
            $offsets .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "{$number} 0 obj\n{$body}\nendobj\n";
        }

        $size = count($objects) + 1;

        return $pdf."xref\n0 {$size}\n0000000000 65535 f \n{$offsets}trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }
}
