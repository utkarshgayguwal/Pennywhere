<?php

namespace Tests\Feature\Imports;

use App\Models\ImportFailure;
use App\Models\StatementImport;
use Tests\Support\ImportsStatements;
use Tests\Support\StatementPdf;
use Tests\TestCase;

class ImportFailureTest extends TestCase
{
    use ImportsStatements;

    public function test_a_failure_stays_known_after_a_discard_without_account_numbers(): void
    {
        $account = $this->sbiAccount($this->registeredUser(), '00000054321');
        $import = $this->import($account, $this->aprilRows());
        $this->assertStringContainsString('2345', $import->error_message);

        $this->deleteJson("/api/imports/{$import->id}")->assertNoContent();

        $failure = ImportFailure::sole();
        $this->assertSame(0, StatementImport::count());
        $this->assertSame([$account->user_id, $account->bank_id], [$failure->user_id, $failure->bank_id]);
        $this->assertSame('This statement is for an account ending in …, not ….', $failure->reason);
    }

    public function test_a_file_that_cannot_be_opened_counts_and_a_good_one_does_not(): void
    {
        $account = $this->sbiAccount($this->registeredUser());
        $this->upload($account, StatementPdf::sbi($this->aprilRows()))->assertAccepted();
        $this->assertSame(0, ImportFailure::count());

        $this->upload($this->sbiAccount($account->user), "%PDF-1.4\nbroken")->assertUnprocessable();
        $this->assertSame(1, ImportFailure::count());
    }
}
