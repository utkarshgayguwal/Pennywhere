<?php

namespace App\Services\Imports;

use App\Enums\CategorySource;
use App\Enums\Direction;
use App\Enums\ImportStatus;
use App\Enums\MerchantKind;
use App\Exceptions\ConflictException;
use App\Exceptions\StatementException;
use App\Exceptions\WrongPdfPasswordException;
use App\Jobs\ProcessStatementJob;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Merchant;
use App\Models\StatementImport;
use App\Parsers\ParserRegistry;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class StatementImportService
{
    public function __construct(
        private readonly PdfTextReader $reader,
        private readonly ParserRegistry $parsers,
    ) {}

    /**
     * Opens the PDF now, while the password is at hand, and leaves the reading to a background job.
     */
    public function start(BankAccount $account, UploadedFile $file, #[SensitiveParameter] ?string $password): StatementImport
    {
        if ($this->parsers->for($account->bank) === null) {
            throw ValidationException::withMessages(['bank_account_id' => "Statements from {$account->bank->name} can’t be read yet."]);
        }

        $hash = hash_file('sha256', $file->getPathname());
        $this->ensureNew($account, $hash);

        try {
            $words = $this->reader->read($file->getPathname(), $password);
        } catch (WrongPdfPasswordException $exception) {
            throw ValidationException::withMessages(['password' => $exception->getMessage()]);
        } catch (StatementException $exception) {
            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }

        return DB::transaction(function () use ($account, $hash, $words): StatementImport {
            // Two uploads at the same moment wait for each other here.
            BankAccount::whereKey($account->id)->lockForUpdate()->first();
            $this->ensureNew($account, $hash);
            $account->imports()->where('status', ImportStatus::Failed)->delete();

            $import = $account->imports()->create([
                'user_id' => $account->user_id,
                'file_hash' => $hash,
                'status' => ImportStatus::Processing,
            ]);

            ProcessStatementJob::dispatch($import->id, $words);

            return $import;
        });
    }

    /**
     * Records the category picked in the preview. A payment to a shop also teaches the app that shop's
     * category. For anyone else the user has to ask for it, because one friend can receive rent and a dinner share.
     */
    public function chooseCategory(StatementImport $import, BankTransaction $transaction, int $categoryId, bool $remember): void
    {
        DB::transaction(function () use ($import, $transaction, $categoryId, $remember): void {
            if (StatementImport::lockForUpdate()->findOrFail($import->id)->status !== ImportStatus::Ready) {
                throw new ConflictException('This statement is no longer waiting for review.');
            }

            $transaction->update(['ledger_account_id' => $categoryId, 'category_source' => CategorySource::User]);

            $merchant = $transaction->merchant;
            $isShopPayment = $merchant?->kind === MerchantKind::Shop && $transaction->direction === Direction::Out;

            if ($merchant !== null && ($remember || $isShopPayment)) {
                $merchant->update(['default_ledger_account_id' => $categoryId]);
                $this->applyToPreview($import, $merchant->load('defaultCategory'));
            }
        });
    }

    /** Files the merchant's other rows in this preview, except those the user or a matching payment decided. */
    private function applyToPreview(StatementImport $import, Merchant $merchant): void
    {
        $directions = array_filter(Direction::cases(), fn (Direction $direction) => $merchant->defaultCategory->accepts($direction));

        $import->transactions()
            ->where('merchant_id', $merchant->id)
            ->whereIn('direction', $directions)
            ->whereIn('category_source', [CategorySource::None, CategorySource::Rule, CategorySource::Merchant])
            ->update(['ledger_account_id' => $merchant->default_ledger_account_id, 'category_source' => CategorySource::Merchant]);
    }

    /**
     * Throws away an import that has not reached the ledger, with its rows.
     */
    public function discard(StatementImport $import): void
    {
        DB::transaction(function () use ($import): void {
            if (StatementImport::lockForUpdate()->findOrFail($import->id)->status === ImportStatus::Confirmed) {
                throw new ConflictException('This statement is already in your ledger, so it can’t be discarded.');
            }

            $merchantIds = $import->transactions()->whereNotNull('merchant_id')->distinct()->pluck('merchant_id');
            $import->delete();

            // Names seen only in this statement go with it. What the user taught the app stays.
            Merchant::whereKey($merchantIds)
                ->whereNull('default_ledger_account_id')
                ->whereDoesntHave('transactions')
                ->delete();
        });
    }

    private function ensureNew(BankAccount $account, string $hash): void
    {
        if ($account->imports()->where('status', ImportStatus::Confirmed)->where('file_hash', $hash)->exists()) {
            throw new ConflictException('You already imported this file.');
        }

        // Rows waiting in one preview would look like duplicates in another, so finish one at a time.
        if ($account->imports()->whereIn('status', [ImportStatus::Processing, ImportStatus::Ready])->exists()) {
            throw new ConflictException('Another statement for this account is waiting. Confirm or discard it first.');
        }
    }
}
