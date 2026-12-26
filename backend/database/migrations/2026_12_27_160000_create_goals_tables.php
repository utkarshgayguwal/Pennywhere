<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ledger_account_id')->comment('Where the money is kept')->constrained();
            $table->string('name', 60);
            $table->decimal('target_amount', 15, 2);
            $table->date('target_date')->nullable();
            $table->boolean('counts_all')->comment('Everything in the account that no other goal has. Otherwise only what is in goal_savings');
            $table->timestamps();
        });

        Schema::create('goal_savings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('goal_id')->constrained()->cascadeOnDelete();
            $table->date('saved_on');
            $table->decimal('amount', 15, 2)->comment('Below zero when taken out of the goal again');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goal_savings');
        Schema::dropIfExists('goals');
    }
};
