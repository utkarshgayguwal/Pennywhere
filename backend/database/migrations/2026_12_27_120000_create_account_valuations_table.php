<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_valuations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ledger_account_id')->constrained()->cascadeOnDelete();
            $table->date('valued_on')->comment('The value counts at the end of this day');
            $table->decimal('amount', 15, 2)->comment('What it is worth, or what is still owed. Never below zero.');
            $table->timestamps();

            $table->unique(['ledger_account_id', 'valued_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_valuations');
    }
};
