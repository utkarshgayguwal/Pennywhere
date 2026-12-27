<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planned_amounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('direction', 3)->comment('in or out');
            $table->decimal('amount', 15, 2);
            $table->date('month')->comment('First day of the month it happens in, or starts in');
            $table->boolean('is_monthly')->comment('Every month from then on. Otherwise once');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planned_amounts');
    }
};
