<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->string('match_type', 20);
            $table->string('pattern');
            $table->timestamps();

            $table->unique(['user_id', 'match_type', 'pattern']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_aliases');
    }
};
