<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->foreignId('own_account_id')->nullable()->after('source')->constrained('ledger_accounts')->restrictOnDelete()
                ->comment('Entries added by hand only: the cash, card or bank side. The other line is the category.');
        });
    }

    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('own_account_id');
        });
    }
};
