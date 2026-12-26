<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ledger_account_id')->constrained()->cascadeOnDelete();
            $table->string('period_type', 10);
            $table->decimal('amount', 15, 2)->nullable()->comment('Empty when the budget stops here');
            $table->date('starts_on')->comment('First day of a month. It counts until a newer row of the same category.');
            $table->timestamps();

            $table->unique(['ledger_account_id', 'starts_on']);
            $table->index(['user_id', 'starts_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
