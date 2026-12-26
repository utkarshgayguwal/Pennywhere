<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statement_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_account_id')->constrained()->restrictOnDelete();
            $table->char('file_hash', 64);
            $table->string('status', 20);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->decimal('opening_balance', 15, 2)->nullable();
            $table->decimal('closing_balance', 15, 2)->nullable();
            $table->decimal('balance_difference', 15, 2)->nullable();
            $table->json('balance_breaks')->nullable();
            $table->unsignedInteger('new_rows')->default(0);
            $table->unsignedInteger('duplicate_rows')->default(0);
            $table->string('error_message')->nullable();
            $table->timestamps();

            $table->index(['bank_account_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statement_imports');
    }
};
