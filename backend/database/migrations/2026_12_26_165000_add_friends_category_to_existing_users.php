<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** New users get it from the starter categories. */
    public function up(): void
    {
        foreach (DB::table('users')->pluck('id') as $userId) {
            $accounts = fn () => DB::table('ledger_accounts')->where('user_id', $userId);

            // Skips a user without starter categories, and one who already has it.
            if ($accounts()->where('code', '5999')->doesntExist() || $accounts()->where('code', '5720')->exists()) {
                continue;
            }

            // A category the user made with this name becomes the one that works in both directions.
            $own = $accounts()->where('type', 'expense')->where('name', 'Friends')->whereNull('code')->value('id');

            if ($own !== null) {
                $accounts()->where('id', $own)->update(['code' => '5720']);

                continue;
            }

            DB::table('ledger_accounts')->insert([
                'user_id' => $userId, 'code' => '5720', 'name' => 'Friends', 'type' => 'expense', 'colour' => '#6D28D9',
                'is_system' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // It may hold transactions by now, so it stays.
    }
};
