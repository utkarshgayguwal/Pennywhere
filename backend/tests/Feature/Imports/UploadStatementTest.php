<?php

namespace Tests\Feature\Imports;

use App\Enums\CategorySource;
use App\Enums\ImportStatus;
use App\Jobs\ProcessStatementJob;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\StatementImport;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\ImportsStatements;
use Tests\Support\StatementPdf;
use Tests\TestCase;

class UploadStatementTest extends TestCase
{
    use ImportsStatements;

    public function test_uploading_creates_a_preview_and_posts_nothing(): void
    {
        $import = $this->import($this->sbiAccount($this->registeredUser(), '12345'), $this->aprilRows());

        $this->assertSame(ImportStatus::Ready, $import->status);
        $this->assertSame(['2026-04-01', '2026-04-04'], [$import->period_start->toDateString(), $import->period_end->toDateString()]);
        $this->assertSame(['10000.00', '55750.00', '0.00'], [$import->opening_balance, $import->closing_balance, $import->balance_difference]);
        $this->assertSame([4, 0], [$import->new_rows, $import->duplicate_rows]);
        $this->assertDatabaseEmpty('journal_entries');

        $lunch = $import->transactions()->with('ledgerAccount')->first();
        $this->assertSame(['2026-04-01', '2026-04-02'], [$lunch->transaction_date->toDateString(), $lunch->post_date->toDateString()]);
        $this->assertSame('400000000001', $lunch->upi_number);
        $this->assertSame('Uncategorized', $lunch->ledgerAccount->name);
        $this->assertSame(CategorySource::None, $lunch->category_source);
        $this->assertStringContainsString('XXXX9999', $lunch->narration);
        $this->assertStringNotContainsString('0099999999999', $lunch->narration);
    }

    public function test_overlapping_statements_skip_rows_already_there(): void
    {
        $account = $this->sbiAccount($this->registeredUser());
        $this->import($account, $this->aprilRows())->update(['status' => ImportStatus::Confirmed]);

        $second = $this->import($account, [
            ...array_slice($this->aprilRows(), 2),
            ['05/04/2026', '05/04/2026', 'CHARGES', '50.00', null, '55,700.00'],
        ]);

        $this->assertSame([1, 2], [$second->new_rows, $second->duplicate_rows]);
        $this->assertSame(5, BankTransaction::count());
    }

    public function test_a_locked_pdf_needs_its_password(): void
    {
        $account = $this->sbiAccount($this->registeredUser());
        $locked = StatementPdf::lock(StatementPdf::sbi($this->aprilRows()), 's3cret');

        $this->upload($account, $locked)->assertUnprocessable()->assertJsonStructure(['errors' => ['password']]);
        $this->upload($account, $locked, ['password' => 'wrong'])->assertUnprocessable()->assertJsonStructure(['errors' => ['password']]);
        $this->assertDatabaseEmpty('statement_imports');

        $this->upload($account, $locked, ['password' => 's3cret'])->assertAccepted();
    }

    public function test_the_queued_job_is_encrypted_and_has_no_password(): void
    {
        config(['queue.default' => 'database']);
        $locked = StatementPdf::lock(StatementPdf::sbi($this->aprilRows()), 's3cret');

        $this->upload($this->sbiAccount($this->registeredUser()), $locked, ['password' => 's3cret'])->assertAccepted();

        $payload = DB::table('jobs')->value('payload');
        $this->assertStringNotContainsString('CAFE', $payload);
        $this->assertStringNotContainsString('s3cret', decrypt(json_decode($payload)->data->command, false));
        $this->assertTrue(is_subclass_of(ProcessStatementJob::class, ShouldBeEncrypted::class));
    }

    public function test_only_one_statement_per_account_can_wait(): void
    {
        $account = $this->sbiAccount($this->registeredUser());
        $this->import($account, $this->aprilRows());

        $this->upload($account, StatementPdf::sbi($this->aprilRows()))->assertConflict();
    }

    public function test_the_same_file_cannot_be_imported_twice(): void
    {
        $account = $this->sbiAccount($this->registeredUser());
        $this->import($account, $this->aprilRows())->update(['status' => ImportStatus::Confirmed]);

        $this->upload($account, StatementPdf::sbi($this->aprilRows()))
            ->assertConflict()
            ->assertJsonPath('message', 'You already imported this file.');
    }

    public function test_a_statement_of_another_account_fails_and_can_be_tried_again(): void
    {
        $account = $this->sbiAccount($this->registeredUser(), '00000099999');
        $import = $this->import($account, $this->aprilRows());

        $this->assertSame(ImportStatus::Failed, $import->status);
        $this->assertSame('This statement is for an account ending in 2345, not 9999.', $import->error_message);
        $this->assertDatabaseEmpty('bank_transactions');

        $account->update(['account_number' => '00000012345']);
        $this->assertSame(ImportStatus::Ready, $this->import($account, $this->aprilRows())->status);
        $this->assertSame(1, StatementImport::count());
    }

    #[TestWith(['9000008934'])]
    #[TestWith(['XXXXXX8934'])]
    #[TestWith(['******8934'])]
    public function test_an_airtel_statement_is_matched_to_its_account(string $printed): void
    {
        $account = BankAccount::factory()->for($this->registeredUser())->create([
            'bank_id' => Bank::where('parser_key', 'airtel')->sole()->id,
            'account_number' => '9000004234',
        ]);
        $pdf = StatementPdf::airtel([['01-04-2026', 'PAYMENT RECEIVED', 'TXN1', null, '50.00', '50.00']], $printed);

        $this->upload($account, $pdf)->assertAccepted();
        $this->assertSame('This statement is for an account ending in 8934, not 4234.', StatementImport::sole()->error_message);

        $account->update(['account_number' => '9000008934']);
        $this->upload($account, $pdf)->assertAccepted();
        $this->assertSame(ImportStatus::Ready, StatementImport::sole()->status);
        $this->assertSame('TXN1', BankTransaction::sole()->reference);
    }

    public function test_a_discarded_import_is_skipped_by_its_job(): void
    {
        Queue::fake();
        $import = $this->import($this->sbiAccount($this->registeredUser()), $this->aprilRows());
        $import->delete();

        Queue::assertPushed(function (ProcessStatementJob $job): bool {
            app()->call([$job, 'handle']);

            return true;
        });
        $this->assertDatabaseEmpty('bank_transactions');
    }

    public function test_wrong_uploads_are_refused(): void
    {
        $user = $this->registeredUser();
        $account = $this->sbiAccount($user);

        $this->upload($account, 'plain text')->assertUnprocessable()->assertJsonStructure(['errors' => ['file']]);
        $this->upload($account, StatementPdf::sbi($this->aprilRows()), ['bank_account_id' => BankAccount::factory()->create()->id])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['bank_account_id']]);
    }
}
