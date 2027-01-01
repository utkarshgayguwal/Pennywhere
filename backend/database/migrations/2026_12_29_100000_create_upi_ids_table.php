<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upi_ids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_account_id')->constrained()->cascadeOnDelete();
            $table->text('upi_id')->comment('Encrypted');
            $table->char('lookup_hash', 64)->comment('Finds an ID that is saved already, which the encrypted text can not');
            $table->timestamps();
            $table->unique(['user_id', 'lookup_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upi_ids');
    }
};
