<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('different_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('journal_entry_id')->comment('Added by hand')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_transaction_id')->comment('The row it is not, nor a part of')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['journal_entry_id', 'bank_transaction_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('different_payments');
    }
};
