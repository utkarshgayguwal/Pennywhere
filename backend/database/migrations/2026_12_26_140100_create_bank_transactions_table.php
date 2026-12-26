<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('statement_import_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_account_id')->constrained()->restrictOnDelete();
            $table->date('transaction_date');
            $table->date('post_date')->nullable();
            $table->text('narration');
            $table->string('reference', 100)->nullable();
            $table->char('upi_number', 12)->nullable();
            $table->string('direction', 3);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->char('row_hash', 64);
            $table->unsignedSmallInteger('source_page');
            $table->foreignId('ledger_account_id')->constrained()->restrictOnDelete()->comment('Preview choice only');
            $table->string('category_source', 20);
            // Not unique: both sides of a transfer between own accounts share one entry.
            $table->foreignId('journal_entry_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['bank_account_id', 'row_hash']);
            $table->index(['bank_account_id', 'transaction_date']);
            $table->index(['user_id', 'upi_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transactions');
    }
};
