<?php

namespace Tests\Feature\Merchants;

use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Models\User;
use App\Parsers\Payee;
use App\Services\Merchants\MerchantResolver;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class MerchantTest extends TestCase
{
    use ImportsStatements;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->actingAs($this->user);
    }

    private function merchant(string $upiId, ?User $user = null): Merchant
    {
        return app(MerchantResolver::class)->resolve(($user ?? $this->user)->id, Payee::upi($upiId));
    }

    private function category(string $name): LedgerAccount
    {
        return $this->user->ledgerAccounts()->where('name', $name)->sole();
    }

    public function test_listing_and_searching_only_my_own(): void
    {
        $this->merchant('paytmqr1@ptys');
        $this->merchant('sample_store@ybl')->update(['name' => 'Corner shop']);
        $this->merchant('theirs@ybl', $this->registeredUser());

        $this->getJson('/api/merchants')->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.transactions_count', 0);
        $this->getJson('/api/merchants?search=corner')->assertJsonPath('data.*.name', ['Corner shop']);
        $this->getJson('/api/merchants?search=sample_store')->assertJsonPath('data.*.bank_names', [['sample_store@ybl']]);
        $this->getJson('/api/merchants?search=%25')->assertJsonPath('meta.total', 0);
    }

    public function test_a_new_name_and_category_reach_the_waiting_preview(): void
    {
        $import = $this->import($this->sbiAccount($this->user), $this->aprilRows());
        $merchant = $this->user->merchants()->sole();

        $this->patchJson("/api/merchants/{$merchant->id}", ['name' => 'Office cafe', 'kind' => 'shop', 'category_id' => $this->category('Mess')->id])
            ->assertOk()
            ->assertJsonPath('data.name', 'Office cafe')
            ->assertJsonPath('data.category.name', 'Mess')
            ->assertJsonPath('data.transactions_count', 1);
        $this->getJson("/api/imports/{$import->id}/transactions")
            ->assertJsonPath('data.0.category.name', 'Mess')
            ->assertJsonPath('data.0.merchant.name', 'Office cafe');

        $this->patchJson("/api/merchants/{$merchant->id}", ['category_id' => null])->assertOk()->assertJsonPath('data.category', null);
        $this->getJson("/api/imports/{$import->id}/transactions")->assertJsonPath('data.0.category_source', 'none');
    }

    public function test_changes_are_checked(): void
    {
        $merchant = $this->merchant('paytmqr1@ptys');

        foreach ([['name' => ''], ['kind' => 'bank'], ['category_id' => LedgerAccount::factory()->create()->id]] as $wrong) {
            $this->patchJson("/api/merchants/{$merchant->id}", $wrong)->assertUnprocessable();
        }

        $theirs = $this->merchant('theirs@ybl', $this->registeredUser());
        $this->patchJson("/api/merchants/{$theirs->id}", ['name' => 'Mine'])->assertNotFound();
    }

    public function test_merging_moves_bank_names_payments_and_the_category(): void
    {
        $import = $this->import($this->sbiAccount($this->user), $this->aprilRows());
        $cafe = $this->user->merchants()->sole();
        $cafe->update(['default_ledger_account_id' => $this->category('Mess')->id]);
        $into = $this->merchant('paytmqr1@ptys');

        $this->postJson("/api/merchants/{$cafe->id}/merge", ['into_id' => $into->id])
            ->assertOk()
            ->assertJsonPath('data.id', $into->id)
            ->assertJsonPath('data.category.name', 'Mess')
            ->assertJsonPath('data.transactions_count', 1)
            ->assertJsonCount(2, 'data.bank_names');

        $this->assertModelMissing($cafe);
        $this->getJson("/api/imports/{$import->id}/transactions")->assertJsonPath('data.0.merchant.name', 'paytmqr1@ptys');
    }

    public function test_merging_only_into_another_of_my_own(): void
    {
        $mine = $this->merchant('paytmqr1@ptys');
        $theirs = $this->merchant('theirs@ybl', $this->registeredUser());

        $this->postJson("/api/merchants/{$mine->id}/merge", ['into_id' => $mine->id])->assertUnprocessable();
        $this->postJson("/api/merchants/{$mine->id}/merge", ['into_id' => $theirs->id])->assertUnprocessable();
        $this->postJson("/api/merchants/{$theirs->id}/merge", ['into_id' => $mine->id])->assertNotFound();
    }
}
