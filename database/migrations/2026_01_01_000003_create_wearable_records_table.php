<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dipisah dari daily_checkins agar impor wearable tetap bisa disimpan
        // walau pengguna belum check-in. Pencocokan memakai (user_id, tanggal).
        Schema::create('wearable_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('record_date');
            $table->unsignedInteger('steps')->nullable();
            $table->unsignedSmallInteger('sleep_minutes')->nullable();
            $table->unsignedSmallInteger('avg_heart_rate')->nullable();
            $table->decimal('spo2', 4, 1)->nullable();
            $table->string('source', 10)->default('csv'); // csv | manual
            $table->timestamps();

            $table->unique(['user_id', 'record_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wearable_records');
    }
};
