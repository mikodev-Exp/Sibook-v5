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
            $table->integer('nilai_esai')->nullable();
            $table->integer('nilai_tulis')->nullable();
            $table->integer('nilai_interview')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permohonan_magangs', function (Blueprint $table) {
            $table->dropColumn(['nilai_esai', 'nilai_tulis', 'nilai_interview']);
        });
    }
};
