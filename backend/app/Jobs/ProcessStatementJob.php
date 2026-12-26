<?php

namespace App\Jobs;

use App\Enums\ImportStatus;
use App\Exceptions\StatementException;
use App\Models\ImportFailure;
use App\Models\StatementImport;
use App\Parsers\Word;
use App\Services\Imports\StatementProcessor;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Reads a statement in the background. It is encrypted because it carries the statement's text,
 * and it never carries the PDF password.
 */
class ProcessStatementJob implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Shorter than the queue's retry_after, so that a slow job never runs twice. */
    public int $timeout = 80;

    /** @var list<array{int, float, float, float, float, string}> */
    private array $words;

    /** @param list<Word> $words */
    public function __construct(private readonly int $importId, array $words)
    {
        $this->words = array_map(fn (Word $word) => array_values(get_object_vars($word)), $words);
        $this->afterCommit();
    }

    public function handle(StatementProcessor $processor): void
    {
        try {
            $processor->process($this->importId, array_map(fn (array $word) => new Word(...$word), $this->words));
        } catch (StatementException $exception) {
            $this->markFailed($exception->getMessage());
        } catch (Throwable $exception) {
            // Reported, not rethrown: the failed jobs table would keep the message, which can hold statement text.
            report($exception);
            $this->markFailed();
        }
    }

    /** Called by the queue when the job is stopped from outside, such as by its timeout. */
    public function failed(): void
    {
        $this->markFailed();
    }

    private function markFailed(string $message = 'Something went wrong while reading this statement.'): void
    {
        $failed = StatementImport::whereKey($this->importId)
            ->where('status', ImportStatus::Processing)
            ->update(['status' => ImportStatus::Failed, 'error_message' => $message]);

        if ($failed === 1) {
            ImportFailure::record(StatementImport::with('bankAccount')->findOrFail($this->importId)->bankAccount, $message);
        }
    }
}
