<?php

namespace Tests\Feature\Categories;

use App\Models\BankTransaction;
use App\Models\LedgerAccount;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class FriendsTest extends TestCase
{
    use ImportsStatements;

    public function test_money_to_and_from_a_friend_is_remembered_and_leaves_the_users_own_share(): void
    {
        $user = $this->registeredUser();
        $account = $this->sbiAccount($user);
        $friends = $user->ledgerAccounts()->where('name', 'Friends')->sole();
        $first = $this->import($account, [
            ['01/04/2026', '01/04/2026', 'WDL TFR UPI/DR/400000000001/ASHA/YESB/asha.sample@ok/UPI', '800.00', null, '9,200.00'],
        ]);
        $this->postJson("/api/imports/{$first->id}/confirm")->assertOk();
        $this->patchJson('/api/transactions/'.BankTransaction::sole()->id, ['category_id' => $friends->id, 'remember' => true])->assertOk();

        $second = $this->import($account, [
            ['02/05/2026', '02/05/2026', 'DEP TFR UPI/CR/400000000002/ASHA/YESB/asha.sample@ok/UPI', null, '500.00', '9,700.00'],
        ]);
        $this->assertSame($friends->id, $second->transactions()->sole()->ledger_account_id);
        $this->postJson("/api/imports/{$second->id}/confirm")->assertOk();

        $period = 'from=2026-04-01&to=2026-05-31';
        $this->getJson("/api/dashboard/widgets/spent?{$period}")->assertJsonPath('data.amount', '300.00');
        $this->getJson("/api/dashboard/widgets/earned?{$period}")->assertJsonPath('data.amount', '0.00');
    }

    public function test_the_migration_gives_it_to_users_who_registered_earlier(): void
    {
        $migration = require database_path('migrations/2026_12_26_165000_add_friends_category_to_existing_users.php');
        $without = $this->registeredUser();
        $without->ledgerAccounts()->where('code', '5720')->delete();
        $own = $this->registeredUser();
        $own->ledgerAccounts()->where('code', '5720')->update(['code' => null]);

        $migration->up();
        $migration->up();

        $this->assertSame(2, LedgerAccount::where('code', '5720')->where('name', 'Friends')->count());
        $this->assertSame(1, $own->ledgerAccounts()->where('name', 'Friends')->count());
    }
}
