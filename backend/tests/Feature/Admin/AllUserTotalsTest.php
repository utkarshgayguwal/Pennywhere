<?php

namespace Tests\Feature\Admin;

use App\Enums\EntrySource;
use App\Enums\Role;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;
use Tests\TestCase;

class AllUserTotalsTest extends TestCase
{
    /** @var Collection<int, User> */
    private Collection $users;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-05-10 12:00:00');
        $this->users = Collection::times(10, fn () => $this->registeredUser());
        $this->users[0]->assignRole(Role::Admin);
    }

    private function spend(User $user, string $category, string $amount, string $date = '2026-04-10'): void
    {
        app(LedgerService::class)->move(
            $user, $date, 'Sample', EntrySource::Manual,
            to: $user->ledgerAccounts()->where('name', $category)->sole(),
            from: $user->ledgerAccounts()->where('name', 'Cash')->sole(),
            amount: BigDecimal::of($amount),
        );
    }

    public function test_an_amount_needs_ten_users(): void
    {
        foreach ($this->users as $user) {
            $this->spend($user, 'Groceries', '100.10');
            // Only nine paid rent, so it is in no sum either.
            $user->is($this->users[9]) || $this->spend($user, 'Rent', '9000.00');
        }

        // Many payments of a few people are still a few people. And a running month is left out.
        $this->spend($this->users[1], 'Groceries', '50.00', '2026-03-10');
        $this->users->each(fn (User $user) => $this->spend($user, 'Groceries', '1.00', '2026-05-01'));

        $this->actingAs($this->users[0])->getJson('/api/admin/totals?months=3')->assertOk()->assertJsonPath('data', [
            'least_users' => 10,
            'months' => ['2026-02', '2026-03', '2026-04'],
            'categories' => [['name' => 'Food', 'amounts' => [null, null, '1001.00'], 'total' => '1001.00']],
            'amounts' => [null, null, '1001.00'],
            'total' => '1001.00',
        ]);
    }

    public function test_only_admins_and_only_whole_months(): void
    {
        $this->actingAs($this->users[1])->getJson('/api/admin/totals?months=3')->assertForbidden();
        $this->actingAs($this->users[0])->getJson('/api/admin/totals?months=2')->assertUnprocessable();
        $this->getJson('/api/admin/totals?months=1')->assertOk()->assertJsonPath('data.categories', [])->assertJsonPath('data.total', '0.00');
    }
}
