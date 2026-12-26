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

    /** Words that banks print in every customer's statement. Any other letter becomes x and any digit 9. */
    private const array SHARED_WORDS = [
        // Table headings
        'date', 'value', 'post', 'txn', 'transaction', 'id', 'particulars', 'details', 'description', 'narration', 'remarks',
        'ref', 'reference', 'no', 'number', 'cheque', 'chq', 'branch', 'code', 'debit', 'credit', 'debits', 'credits',
        'withdrawal', 'withdrawals', 'deposit', 'deposits', 'amount', 'balance', 'inr', 'rs', 'dr', 'cr',
        // Around the table
        'page', 'statement', 'account', 'summary', 'total', 'opening', 'closing', 'brought', 'carried', 'forward',
        // Descriptions
        'payment', 'made', 'received', 'via', 'upi', 'to', 'from', 'vpa', 'vp', 'against', 'rrn', 'wdl', 'dep', 'tfr', 'neft', 'imps', 'atm',
    ];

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
        // Each run of letters is looked at alone, so the headings in "Ref.No./Cheque" stay readable.
        $text = preg_replace_callback(
            '/[\p{L}\p{M}]+/u',
            fn (array $run) => in_array(strtolower($run[0]), self::SHARED_WORDS, true) ? $run[0] : str_repeat('x', mb_strlen($run[0])),
            preg_replace('/\p{N}/u', '9', $word->text),
        );

        return sprintf('p%d x%.1f-%.1f y%.1f-%.1f %s', $word->page, $word->left, $word->right, $word->top, $word->bottom, $text);
    }
}
