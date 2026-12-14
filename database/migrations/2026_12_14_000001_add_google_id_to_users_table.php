<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id', 64)->nullable()->unique()->after('email');
            // Akun yang dibuat lewat Google tidak punya kata sandi.
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Akun Google-only tidak punya kata sandi; beri nilai acak agar kolom bisa dikembalikan NOT NULL.
        DB::table('users')->whereNull('password')->update(['password' => bcrypt(Str::random(40))]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn('google_id');
            $table->string('password')->nullable(false)->change();
        });
    }
};
