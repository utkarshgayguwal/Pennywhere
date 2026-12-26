<?php

namespace Tests\Feature\Imports;

use App\Models\LedgerAccount;
use App\Models\MerchantAlias;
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

    /** @param array<string, mixed> $extra */
    private function choose(StatementImport $import, int $row, string $category, array $extra = []): TestResponse
    {
        $id = $import->transactions()->orderBy('id')->skip($row)->firstOrFail()->id;

        return $this->patchJson("/api/imports/{$import->id}/transactions/{$id}", ['category_id' => $this->category($category)->id, ...$extra])
            ->assertOk();
    }

    public function test_a_category_chosen_for_a_shop_is_remembered(): void
    {
        $shop = 'SAMPLE STORE/YESB/paytmqr1@ok';
        $account = $this->sbiAccount($this->user);
        $import = $this->import($account, [
            $this->paid($shop, 900),
            $this->paid($shop, 800, '400000000002'),
            $this->paid($shop, 700, '400000000003'),
            $this->received($shop, 800),
        ]);
        $this->choose($import, 2, 'Medicines');
        $this->choose($import, 0, 'Groceries')->assertJsonPath('data.merchant.remembered_category_id', $this->category('Groceries')->id);

        $this->rows($import)
            ->assertJsonPath('data.1.category.name', 'Groceries')
            ->assertJsonPath('data.1.category_source', 'merchant')
            ->assertJsonPath('data.2.category.name', 'Medicines')
            ->assertJsonPath('data.3.category.name', 'Uncategorized income');

        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();
        $next = $this->import($account, [$this->paid($shop, 600, '400000000004')]);
        $this->rows($next)->assertJsonPath('data.0.category.name', 'Groceries');
    }

    public function test_a_category_chosen_for_a_person_is_remembered_only_when_asked(): void
    {
        $friend = 'SAMPLE PERSON/YESB/9000000000@ok';
        $import = $this->import($this->sbiAccount($this->user), [$this->paid($friend, 900), $this->paid($friend, 800, '400000000002')]);

        $this->choose($import, 0, 'Mess')->assertJsonPath('data.merchant.remembered_category_id', null);
        $this->rows($import)->assertJsonPath('data.1.category_source', 'none');

        $this->choose($import, 0, 'Mess', ['remember' => true]);
        $this->rows($import)->assertJsonPath('data.1.category.name', 'Mess');
    }

    public function test_what_one_user_teaches_never_reaches_another(): void
    {
        $rows = [$this->paid('SAMPLE STORE/YESB/paytmqr1@ok', 900)];
        $this->choose($this->import($this->sbiAccount($this->user), $rows), 0, 'Groceries');

        $theirs = $this->import($this->sbiAccount($this->registeredUser()), $rows);

        $this->rows($theirs)->assertJsonPath('data.0.category_source', 'none')->assertJsonPath('data.0.merchant.remembered_category_id', null);
    }

    public function test_discarding_forgets_new_names_but_not_what_was_taught(): void
    {
        $rows = [$this->paid('SAMPLE STORE/YESB/paytmqr1@ok', 900), $this->paid('SAMPLE PERSON/YESB/9000000000@ok', 800, '400000000002')];
        $account = $this->sbiAccount($this->user);
        $import = $this->import($account, $rows);
        $this->choose($import, 0, 'Groceries');

        $this->deleteJson("/api/imports/{$import->id}")->assertNoContent();

        $this->assertSame(['samplestore|paytmqr1@ok'], MerchantAlias::pluck('pattern')->all());
        $this->rows($this->import($account, $rows))->assertJsonPath('data.0.category.name', 'Groceries');
    }
}
