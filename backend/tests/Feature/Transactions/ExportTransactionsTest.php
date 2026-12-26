<?php

namespace Tests\Feature\Transactions;

use App\Models\BankTransaction;
use App\Models\User;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class ExportTransactionsTest extends TestCase
{
    use ImportsStatements;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $account = $this->sbiAccount($this->user);
        $account->update(['nickname' => 'Salary account']);
        $import = $this->import($account, [
            ['01/04/2026', '02/04/2026', 'WDL TFR UPI/DR/400000000001/SAMPLE MART/YESB/paytmqr1@ok/UPI', '1,000.00', null, '9,000.00'],
            ['03/04/2026', '03/04/2026', 'DEP TFR NEFT*ABCD0001234*N400000000002*SAMPLE EMPLOYER', null, '50,000.00', '59,000.00'],
        ]);
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();
    }

    private function category(string $name): int
    {
        return $this->user->ledgerAccounts()->where('name', $name)->sole()->id;
    }

    /** @return list<list<string>> without the headings */
    private function rows(string $query = ''): array
    {
        $file = $this->get("/api/transactions/export?{$query}")->assertOk()->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}Date,Description,", $file);

        return array_map(fn (string $line) => str_getcsv($line, escape: ''), array_slice(explode("\n", trim($file)), 1));
    }

    public function test_the_file_has_every_transaction_with_its_details(): void
    {
        $row = BankTransaction::where('direction', 'out')->sole();
        $this->patchJson("/api/transactions/{$row->id}", ['category_id' => $this->category('Groceries')])->assertOk();
        $this->putJson("/api/transactions/{$row->id}/tags", ['tags' => ['Diwali', 'Home']])->assertOk();
        $this->postJson('/api/entries', [
            'direction' => 'out', 'amount' => '20', 'date' => '2026-04-05', 'description' => '=HYPERLINK("x")',
            'account_id' => $this->category('Cash'), 'category_id' => $this->category('Eating out'),
        ])->assertCreated();

        $rows = $this->rows('sort=date');
        $this->assertCount(3, $rows);
        $this->assertSame(['2026-04-01', $row->narration, $row->merchant->name, 'Salary account', 'Food > Groceries', '1000.00', '', 'Diwali, Home', 'No'], $rows[0]);
        $this->assertSame(['50000.00', 'No'], [$rows[1][6], $rows[1][8]]);
        // Text that a spreadsheet would run as a formula is made harmless.
        $this->assertSame(['2026-04-05', '\'=HYPERLINK("x")', '', 'Cash', 'Food > Eating out', '20.00', '', '', 'Yes'], $rows[2]);
    }

    public function test_a_split_payment_gets_a_row_for_each_part_that_is_asked_for(): void
    {
        $row = BankTransaction::where('direction', 'out')->sole();
        $this->putJson("/api/transactions/{$row->id}/split", ['parts' => [
            ['category_id' => $this->category('Groceries'), 'amount' => '700'], ['category_id' => $this->category('Repairs'), 'amount' => '300'],
        ]])->assertOk();

        $this->assertSame([['Food > Groceries', '700.00'], ['Home > Repairs', '300.00']], array_map(fn (array $row) => [$row[4], $row[5]], $this->rows('direction=out')));
        $this->assertSame(['700.00'], array_column($this->rows("category_id={$this->category('Food')}"), 5));
    }

    public function test_it_uses_the_filters_and_only_the_users_own_rows(): void
    {
        $this->assertCount(1, $this->rows('search=employer'));
        $this->getJson('/api/transactions/export?sort=wrong')->assertJsonValidationErrors('sort');

        $this->actingAs($this->registeredUser());
        $this->assertSame([], $this->rows());
    }
}
