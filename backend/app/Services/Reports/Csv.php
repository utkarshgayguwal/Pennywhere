<?php

namespace App\Services\Reports;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sends a table as a file that Excel and Google Sheets open. Rows are written one by one, so a long list needs little memory.
 */
class Csv
{
    /**
     * @param  list<string>  $headings
     * @param  iterable<list<string|null>>  $rows
     */
    public static function download(string $name, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows): void {
            $file = fopen('php://output', 'w');
            // Tells Excel that the text is UTF-8.
            fwrite($file, "\u{FEFF}");
            fputcsv($file, $headings, escape: '');

            foreach ($rows as $row) {
                fputcsv($file, array_map(self::safe(...), $row), escape: '');
            }

            fclose($file);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A spreadsheet runs text that starts like a formula, and whoever sends money can choose some of that text. An amount may start with a minus. */
    private static function safe(?string $cell): string
    {
        $cell ??= '';

        return preg_match('/^[=+\-@\t\r]/', $cell) && ! preg_match('/^-?\d+\.\d{2}$/', $cell) ? "'{$cell}" : $cell;
    }
}
