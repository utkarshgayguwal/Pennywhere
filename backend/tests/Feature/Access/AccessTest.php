<?php

namespace Tests\Feature\Access;

use App\Enums\Role;
use App\Models\AccessGrant;
use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\Merchant;
use App\Models\User;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use ImportsStatements;

    private const string APRIL = 'from=2026-04-01&to=2026-04-30';

    private User $user;

    private User $admin;

    private BankAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-05-10 12:00:00');
        $this->user = $this->registeredUser();
        $this->admin = $this->registeredUser()->assignRole(Role::Admin);
        $this->bank = $this->sbiAccount($this->user);
        $import = $this->import($this->bank, $this->aprilRows());
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();
    }

    private function ask(string $scope = 'transactions'): int
    {
        return $this->actingAs($this->admin)
            ->postJson("/api/admin/users/{$this->user->id}/access", ['scope' => $scope, 'reason' => 'You asked for help with your totals'])
            ->assertCreated()->json('data.id');
    }

    private function allow(string $scope = 'transactions', int $days = 7): int
    {
        $id = $this->ask($scope);
        $this->actingAs($this->user)->postJson("/api/access/{$id}/allow", ['scope' => $scope, 'days' => $days])->assertOk()->assertJsonPath('data.status', 'active');

        return $id;
    }

    /** What the admin gets for the totals and for the transactions. */
    private function assertSees(int $totals, int $transactions): void
    {
        $this->actingAs($this->admin);
        $this->getJson("/api/admin/users/{$this->user->id}/totals?".self::APRIL)->assertStatus($totals);
        $this->getJson("/api/admin/users/{$this->user->id}/transactions?".self::APRIL)->assertStatus($transactions);
    }

    public function test_an_admin_sees_nothing_without_permission(): void
    {
        $this->assertSees(403, 403);

        $id = $this->ask();
        $this->assertSees(403, 403);

        $this->actingAs($this->user)->postJson("/api/access/{$id}/decline")->assertOk()->assertJsonPath('data.status', 'declined');
        $this->assertSees(403, 403);
        $this->actingAs($this->user)->postJson("/api/access/{$id}/allow", ['scope' => 'totals', 'days' => 1])->assertConflict();
        $this->assertSame(0, AuditLog::where('action', 'access_used')->count());
    }

    public function test_totals_are_shown_while_they_are_allowed(): void
    {
        $this->allow('totals');

        $this->actingAs($this->admin)->getJson("/api/admin/users/{$this->user->id}/totals?from=2026-03-01&to=2026-04-30")->assertOk()
            ->assertJsonPath('data.name', $this->user->name)
            ->assertJsonPath('data.months', ['2026-03', '2026-04'])
            ->assertJsonPath('data.earned', ['amounts' => ['0.00', '50000.00'], 'total' => '50000.00'])
            ->assertJsonPath('data.spent', ['amounts' => ['0.00', '250.00'], 'total' => '250.00'])
            ->assertJsonPath('data.invested.total', '0.00')
            ->assertJsonPath('data.categories.0.total', '250.00')
            ->assertJsonMissingPath('data.categories.0.id');
        $this->assertSees(200, 403);
    }

    public function test_transactions_come_without_the_banks_text(): void
    {
        $this->allow();
        $this->user->ledgerAccounts()->where('name', 'Cash')->sole();
        $this->actingAs($this->user)->postJson('/api/entries', [
            'direction' => 'out', 'amount' => '80', 'date' => '2026-04-20', 'description' => 'Tea with Sample Friend',
            'account_id' => $this->user->ledgerAccounts()->where('name', 'Cash')->sole()->id, 'category_id' => $this->user->ledgerAccounts()->where('name', 'Groceries')->sole()->id,
        ])->assertCreated();

        $reply = $this->actingAs($this->admin)->getJson("/api/admin/users/{$this->user->id}/transactions?".self::APRIL)->assertOk()->assertJsonCount(5, 'data')->assertJsonPath('meta.scope', 'transactions');
        $row = collect($reply->json('data'))->firstWhere('amount', '250.00');

        // The whole reply for a row, so that a new field can't slip in unnoticed.
        $this->assertSame(['id', 'date', 'direction', 'amount', 'payee', 'by_hand', 'parts'], array_keys($row));
        $this->assertSame('Person', $row['payee']);

        foreach (['SAMPLE', 'Sample', 'samplecafe', 'UPI', 'NEFT', 'ATM CASH', 'Tea', $this->bank->nickname, $this->user->email] as $secret) {
            $this->assertStringNotContainsString($secret, $reply->content());
        }
    }

    #[TestWith(['Sample Cafe', 'Sample Cafe'])]
    #[TestWith(['cafe@okbank', 'Shop'])]
    #[TestWith(['Cafe 9900000000', 'Shop'])]
    public function test_a_shop_is_named_unless_the_name_holds_a_number_or_upi_id(string $name, string $shown): void
    {
        Merchant::where('user_id', $this->user->id)->where('name', 'like', '%CAFE%')->sole()->update(['kind' => 'shop', 'name' => $name]);
        $this->allow();

        $data = $this->actingAs($this->admin)->getJson("/api/admin/users/{$this->user->id}/transactions?".self::APRIL)->json('data');
        $this->assertSame($shown, collect($data)->firstWhere('amount', '250.00')['payee']);
    }

    public function test_access_ends_by_itself_and_can_be_stopped(): void
    {
        $id = $this->allow(days: 1);
        $this->travel(23)->hours();
        $this->assertSees(200, 200);
        $this->travel(1)->hours();
        $this->assertSees(403, 403);
        $this->actingAs($this->user)->getJson('/api/access')->assertJsonPath('data.0.status', 'expired');
        $this->postJson("/api/access/{$id}/stop")->assertConflict();

        $second = $this->allow(days: 30);
        $this->assertSees(200, 200);
        $this->actingAs($this->user)->postJson("/api/access/{$second}/stop")->assertOk()->assertJsonPath('data.status', 'stopped');
        $this->assertSees(403, 403);
    }

    public function test_the_user_can_allow_less_but_not_more_than_was_asked(): void
    {
        $id = $this->ask('totals');
        $this->actingAs($this->user);
        $this->postJson("/api/access/{$id}/allow", ['scope' => 'transactions', 'days' => 7])->assertConflict();
        $this->postJson("/api/access/{$id}/allow", ['scope' => 'totals', 'days' => 365])->assertUnprocessable();
        $this->postJson("/api/access/{$id}/decline")->assertOk();

        $id = $this->ask('transactions');
        $this->actingAs($this->user)->postJson("/api/access/{$id}/allow", ['scope' => 'totals', 'days' => 7])->assertOk()->assertJsonPath('data.scope', 'totals');
        $this->assertSees(200, 403);
    }

    public function test_a_request_for_more_does_not_ask_for_the_totals_again(): void
    {
        $this->allow('totals', 7);
        $id = $this->ask('transactions');

        $this->actingAs($this->user)->getJson('/api/access')
            ->assertJsonPath('data.0.sees_totals_until', '2026-05-17T12:00:00.000000Z')
            ->assertJsonPath('data.1.sees_totals_until', null);
        $this->postJson("/api/access/{$id}/allow", ['scope' => 'totals', 'days' => 1])->assertConflict();
        $this->postJson("/api/access/{$id}/allow", ['scope' => 'transactions', 'days' => 1])->assertOk();
        $this->assertSees(200, 200);

        // The totals stay for as long as they were allowed.
        $this->travel(1)->days();
        $this->assertSees(200, 403);

        // Once those have ended too, a request that is still open is about both again.
        $this->ask('transactions');
        $this->travel(6)->days();
        $this->actingAs($this->user)->getJson('/api/access')->assertJsonPath('data.0.sees_totals_until', null);
    }

    public function test_declining_more_keeps_the_totals(): void
    {
        $this->allow('totals');
        $id = $this->ask('transactions');
        $this->actingAs($this->user)->postJson("/api/access/{$id}/decline")->assertOk();
        $this->assertSees(200, 403);
    }

    public function test_the_user_sees_every_look(): void
    {
        $this->allow();
        $this->assertSees(200, 200);
        $this->getJson("/api/admin/users/{$this->user->id}/totals?from=2026-04-30&to=2026-04-01")->assertUnprocessable();

        $this->actingAs($this->user)->getJson('/api/access')->assertOk()
            ->assertJsonPath('meta.waiting', 0)
            ->assertJsonPath('data.0.admin.name', $this->admin->name)
            ->assertJsonPath('data.0.views_count', 2)
            ->assertJsonPath('data.0.views.0.scope', 'transactions')
            ->assertJsonPath('data.0.views.0.page', 1)
            ->assertJsonPath('data.0.views.1.scope', 'totals')
            ->assertJsonPath('data.0.views.1.from', '2026-04-01')
            ->assertJsonPath('data.0.views.1.seen_at', '2026-05-10T12:00:00.000000Z');
    }

    public function test_a_permission_is_for_one_admin_and_one_user(): void
    {
        $id = $this->allow();
        $otherAdmin = $this->registeredUser()->assignRole(Role::Admin);
        $this->actingAs($otherAdmin)->getJson("/api/admin/users/{$this->user->id}/totals?".self::APRIL)->assertForbidden();
        $this->deleteJson("/api/admin/access/{$id}")->assertNotFound();
        $this->getJson('/api/admin/users?search='.urlencode($this->user->email))->assertJsonPath('data.0.access', []);

        $stranger = $this->registeredUser();
        $this->actingAs($this->admin)->getJson("/api/admin/users/{$stranger->id}/totals?".self::APRIL)->assertForbidden();

        // Someone who is no admin any more loses it, and nobody else can answer for the user.
        foreach (['allow', 'decline', 'stop'] as $action) {
            $this->actingAs($stranger)->postJson("/api/access/{$id}/{$action}", ['scope' => 'totals', 'days' => 1])->assertNotFound();
            $this->actingAs($this->admin)->postJson("/api/access/{$id}/{$action}", ['scope' => 'totals', 'days' => 1])->assertNotFound();
        }

        $this->getJson('/api/access')->assertJsonCount(0, 'data');
        $this->admin->removeRole(Role::Admin);
        $this->actingAs($this->admin->fresh())->getJson("/api/admin/users/{$this->user->id}/totals?".self::APRIL)->assertForbidden();
    }

    public function test_an_admin_asks_once_and_can_take_it_back(): void
    {
        $url = "/api/admin/users/{$this->user->id}/access";
        $this->actingAs($this->user)->postJson($url, ['scope' => 'totals', 'reason' => 'I would like to see'])->assertForbidden();
        $this->actingAs($this->admin)->postJson($url, ['scope' => 'totals', 'reason' => 'x'])->assertUnprocessable();
        $this->postJson("/api/admin/users/{$this->admin->id}/access", ['scope' => 'totals', 'reason' => 'My own totals'])->assertConflict();

        $id = $this->ask('totals');
        $this->postJson($url, ['scope' => 'transactions', 'reason' => 'I would like to see'])->assertConflict();
        $this->getJson('/api/admin/users?search='.urlencode($this->user->email))->assertJsonPath('data.0.access.0.status', 'waiting');
        $this->deleteJson("/api/admin/access/{$id}")->assertNoContent();
        $this->assertSame(0, AccessGrant::count());

        // With the totals, only the transactions are left to ask for.
        $id = $this->allow('totals');
        $this->actingAs($this->admin)->postJson($url, ['scope' => 'totals', 'reason' => 'I would like to see'])->assertConflict();
        $this->deleteJson("/api/admin/access/{$id}")->assertConflict();
        $this->ask('transactions');
        $this->actingAs($this->user)->getJson('/api/access')->assertJsonPath('meta.waiting', 1)->assertJsonPath('data.0.status', 'waiting')->assertJsonPath('data.1.status', 'active');
    }
}
