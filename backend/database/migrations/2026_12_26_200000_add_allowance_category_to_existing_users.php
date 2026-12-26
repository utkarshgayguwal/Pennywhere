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

            // Skips a user without starter categories, and one who already has it or made one with this name.
            if ($accounts()->where('code', '4999')->doesntExist()
                || $accounts()->where('code', '4050')->exists()
                || $accounts()->where('type', 'income')->where('name', 'Allowance')->exists()) {
                continue;
            }

            DB::table('ledger_accounts')->insert([
                'user_id' => $userId, 'code' => '4050', 'name' => 'Allowance', 'type' => 'income', 'colour' => '#BE185D',
                'is_system' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // It may hold transactions by now, so it stays.
    }
};
