<?php

namespace Tests\Support;

use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\StatementImport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

trait ImportsStatements
{
    protected const string LUNCH = 'WDL TFR UPI/DR/400000000001/SAMPLE CAFE/YESB/samplecafe@ok/UPI 0099999999999 AT 01234 SAMPLE TOWN';

    protected function sbiAccount(User $user, ?string $number = null): BankAccount
    {
        return BankAccount::factory()->for($user)->create([
            'bank_id' => Bank::where('parser_key', 'sbi')->sole()->id,
            'account_number' => $number,
        ]);
    }

    /** @return list<array{string, string, string, ?string, ?string, string}> */
    protected function aprilRows(): array
    {
        return [
            ['01/04/2026', '02/04/2026', self::LUNCH, '250.00', null, '9,750.00'],
            ['03/04/2026', '03/04/2026', 'DEP TFR NEFT*ABCD0001234*N400000000002*SAMPLE EMPLOYER', null, '50,000.00', '59,750.00'],
            ['04/04/2026', '04/04/2026', 'ATM CASH 1234', '2,000.00', null, '57,750.00'],
            ['04/04/2026', '04/04/2026', 'ATM CASH 1234', '2,000.00', null, '55,750.00'],
        ];
    }

    /** @param array<string, mixed> $extra */
    protected function upload(BankAccount $account, string $pdf, array $extra = []): TestResponse
    {
        return $this->actingAs($account->user)->post('/api/imports', [
            'bank_account_id' => $account->id,
            'file' => UploadedFile::fake()->createWithContent('statement.pdf', $pdf),
            ...$extra,
        ], ['Accept' => 'application/json']);
    }

    /** @param list<array{string, string, string, ?string, ?string, string}> $rows */
    protected function import(BankAccount $account, array $rows): StatementImport
    {
        $this->upload($account, StatementPdf::sbi($rows))->assertAccepted();

        return StatementImport::latest('id')->firstOrFail();
    }
}
