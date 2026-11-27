<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Salinan token terenkripsi (APP_KEY) agar QR bisa ditampilkan ulang
        // tanpa memutus ponsel yang sudah terpasang.
        Schema::table('users', function (Blueprint $table) {
            $table->text('api_token_encrypted')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('api_token_encrypted');
        });
    }
};
