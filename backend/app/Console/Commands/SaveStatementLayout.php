<?php

namespace App\Console\Commands;

use App\Exceptions\StatementException;
use App\Exceptions\WrongPdfPasswordException;
use App\Parsers\Word;
use App\Services\Imports\PdfTextReader;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

use function Laravel\Prompts\password;

/**
 * For fixing a parser without seeing anyone's data: keeps where words sit on the page, hides what they say.
 */
#[Signature('app:statement-layout {file : The statement PDF}')]
#[Description('Save where the words of a statement sit, with every name, number and amount hidden')]
class SaveStatementLayout extends Command
{
    private const string OUTPUT = 'statement-layout.txt';

    /** Table words that every statement shares. Any other letter becomes x and any digit 9. */
    private const string SHARED_WORDS = '/^(date|particulars|details|transaction|id|debit|credit|balance|page|payment|made|received|via|upi|to|from|vpa|vp|against|rrn)$/i';

    public function handle(PdfTextReader $reader): int
    {
        if (! is_file($this->argument('file'))) {
            $this->components->error('There is no file at that path.');

            return self::FAILURE;
        }

        try {
            $words = $reader->read($this->argument('file'), password('PDF password (leave empty if it has none)'));
        } catch (WrongPdfPasswordException|StatementException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        Storage::disk('local')->put(self::OUTPUT, implode("\n", array_map($this->describe(...), $words))."\n");
        $this->components->info('Saved to '.Storage::disk('local')->path(self::OUTPUT));

        return self::SUCCESS;
    }

    private function describe(Word $word): string
    {
        $text = preg_match(self::SHARED_WORDS, $word->text) === 1
            ? $word->text
            : preg_replace(['/\p{N}/u', '/[\p{L}\p{M}]/u'], ['9', 'x'], $word->text);

        return sprintf('p%d x%.1f-%.1f y%.1f-%.1f %s', $word->page, $word->left, $word->right, $word->top, $word->bottom, $text);
    }
}
