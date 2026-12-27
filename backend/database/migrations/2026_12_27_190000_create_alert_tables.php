<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alert_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->decimal('limit_value', 15, 2)->nullable()->comment('Percent, days or rupees, depending on the type');
            $table->boolean('is_active');
            $table->timestamps();

            $table->unique(['user_id', 'type']);
        });

        Schema::create('read_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('alert_key', 100)->comment('What the alert is about, such as due:12:2026-12-28');
            $table->timestamp('read_at');

            $table->unique(['user_id', 'alert_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('read_alerts');
        Schema::dropIfExists('alert_rules');
    }
};
