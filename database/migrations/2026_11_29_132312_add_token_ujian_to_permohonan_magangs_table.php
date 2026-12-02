<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('permohonan_magangs', function (Blueprint $table) {
            $table->string('token_ujian', 10)->nullable(); // Token 6 digit
            $table->timestamp('token_verified_at')->nullable(); // Kapan token dimasukkan
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permohonan_magangs', function (Blueprint $table) {
            $table->dropColumn(['token_ujian', 'token_verified_at']);
        });
    }
};
