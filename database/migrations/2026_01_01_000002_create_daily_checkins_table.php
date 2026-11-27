<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('checkin_date');
            $table->decimal('sleep_hours', 4, 2);
            $table->unsignedTinyInteger('sleep_quality');   // 1-5
            $table->unsignedTinyInteger('stress_level');    // 1-5
            $table->unsignedTinyInteger('caffeine_cups')->default(0);
            $table->unsignedTinyInteger('water_glasses')->default(0);
            $table->json('symptoms');
            $table->string('notes', 500)->nullable();
            $table->unsignedTinyInteger('recovery_score')->nullable(); // 0-100, dihitung server
            $table->timestamps();

            $table->unique(['user_id', 'checkin_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_checkins');
    }
};
