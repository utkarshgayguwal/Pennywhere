<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grouped_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_transaction_id')->comment('The one payment that these were')->constrained()->cascadeOnDelete();
            $table->foreignId('own_account_id')->constrained('ledger_accounts');
            $table->foreignId('ledger_account_id')->comment('Its category')->constrained();
            $table->date('entry_date');
            $table->string('description');
            $table->decimal('amount', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grouped_entries');
    }
};
