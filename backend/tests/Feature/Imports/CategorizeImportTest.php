<?php

namespace Tests\Feature\Imports;

use App\Models\LedgerAccount;
use App\Models\StatementImport;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class CategorizeImportTest extends TestCase
{
    use ImportsStatements;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
    }

    /** @return array{string, string, string, ?string, ?string, string} */
    private function paid(string $to, int $balance, string $number = '400000000001'): array
    {
        return ['01/04/2026', '01/04/2026', "WDL TFR UPI/DR/{$number}/{$to}/UPI", '100.00', null, "{$balance}.00"];
    }

    /** @return array{string, string, string, ?string, ?string, string} */
    private function received(string $from, int $balance): array
    {
        return ['01/04/2026', '01/04/2026', "DEP TFR UPI/CR/400000000099/{$from}/UPI", null, '100.00', "{$balance}.00"];
    }

    private function category(string $name): LedgerAccount
    {
        return $this->user->ledgerAccounts()->where('name', $name)->sole();
    }

    private function rows(StatementImport $import): TestResponse
    {
        return $this->getJson("/api/imports/{$import->id}/transactions")->assertOk();
    }

    public function test_known_brands_get_a_category_and_unknown_payees_do_not(): void
    {
        $import = $this->import($this->sbiAccount($this->user), [
            $this->paid('SWIGGY/YESB/upiswiggy@ok', 900),
            $this->paid('SAMPLE PERSON/YESB/9000000000@ok', 800, '400000000002'),
        ]);

        $this->rows($import)
            ->assertJsonPath('data.0.category.name', 'Eating out')
            ->assertJsonPath('data.0.category_source', 'rule')
            ->assertJsonPath('data.1.category.name', 'Uncategorized')
            ->assertJsonPath('data.1.category_source', 'none');
    }

    public function test_money_coming_in_is_never_filed_as_spending(): void
    {
        $import = $this->import($this->sbiAccount($this->user), [$this->received('SWIGGY/YESB/upiswiggy@ok', 900)]);

        $this->rows($import)->assertJsonPath('data.0.category.name', 'Uncategorized income');
    }

    public function test_a_rule_that_is_off_or_whose_category_is_archived_is_skipped(): void
    {
        $this->user->categorizationRules()->where('value', 'swiggy')->update(['is_active' => false]);
        $this->category('Cabs and autos')->update(['archived_at' => now()]);
        $import = $this->import($this->sbiAccount($this->user), [
            $this->paid('SWIGGY/YESB/upiswiggy@ok', 900),
            $this->paid('UBER/YESB/uber@ok', 800, '400000000002'),
        ]);

        $this->rows($import)->assertJsonPath('data.0.category_source', 'none')->assertJsonPath('data.1.category_source', 'none');
    }
}
