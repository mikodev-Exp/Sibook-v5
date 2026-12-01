<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa_profiles', function (Blueprint $table) {
            $table->decimal('nilai_rangkuman', 5, 2)->nullable()->after('no_hp_dosen_pembimbing');
            $table->text('catatan_wawancara')->nullable()->after('nilai_rangkuman');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa_profiles', function (Blueprint $table) {
            $table->dropColumn(['nilai_rangkuman', 'catatan_wawancara']);
        });
    }
};
