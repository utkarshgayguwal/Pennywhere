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
}
