<?php

namespace App\Services\Imports;

use App\Exceptions\StatementException;
use App\Exceptions\WrongPdfPasswordException;
use App\Parsers\Word;
use Illuminate\Support\Facades\Process;
use SensitiveParameter;

/**
 * Opens a statement PDF and returns its words. The password and the unlocked PDF only ever pass
 * between processes in memory: neither is written to disk, logged or put in a command argument.
 */
class PdfTextReader
{
    private const int TIMEOUT_SECONDS = 30;

    /** qpdf exits with 3 when it succeeded but had warnings. */
    private const array QPDF_SUCCESS = [0, 3];

    /** @return list<Word> */
    public function read(string $path, #[SensitiveParameter] ?string $password = null): array
    {
        return $this->words($this->unlock($path, $password));
    }

    private function unlock(string $path, #[SensitiveParameter] ?string $password): string
    {
        $result = Process::timeout(self::TIMEOUT_SECONDS)
            ->input(($password ?? '')."\n")
            ->run(['qpdf', '--password-file=-', '--decrypt', $path, '-']);

        if (in_array($result->exitCode(), self::QPDF_SUCCESS, true)) {
            return $result->output();
        }

        if (str_contains($result->errorOutput(), 'invalid password')) {
            throw new WrongPdfPasswordException;
        }

        throw new StatementException('This file could not be opened. Download the PDF from your bank again and retry.');
    }

    /** @return list<Word> */
    private function words(string $pdf): array
    {
        $result = Process::timeout(self::TIMEOUT_SECONDS)->input($pdf)->run(['pdftotext', '-bbox', '-', '-']);

        if ($result->failed()) {
            throw new StatementException('The text in this PDF could not be read.');
        }

        preg_match_all(
            '~<page |<word xMin="([\d.-]+)" yMin="([\d.-]+)" xMax="([\d.-]+)" yMax="([\d.-]+)">(.*?)</word>~u',
            $result->output(),
            $matches,
            PREG_SET_ORDER,
        );

        $page = 0;
        $words = [];

        foreach ($matches as $match) {
            if (! isset($match[5])) {
                $page++;

                continue;
            }

            $text = html_entity_decode($match[5], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $words[] = new Word($page, (float) $match[1], (float) $match[2], (float) $match[3], (float) $match[4], $text);
        }

        if ($words === []) {
            throw new StatementException('This PDF has no readable text. It may be a scan, which the app can’t read yet.');
        }

        return $words;
    }
}
