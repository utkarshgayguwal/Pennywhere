<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->decimal('owed_amount', 15, 2)->comment('Still owed at the end of owed_on, without future interest');
            $table->date('owed_on');
            $table->decimal('yearly_rate', 6, 3)->comment('Interest in percent');
            $table->decimal('emi', 15, 2)->comment('Paid each month');
            $table->unsignedTinyInteger('emi_day')->comment('Day of the month. A shorter month uses its last day');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
