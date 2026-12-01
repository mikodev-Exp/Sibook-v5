<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa_profiles', function (Blueprint $table) {
            $table->string('asuransi_kegiatan')->nullable()->after('punya_bpjs');
            $table->text('link_bukti_asuransi')->nullable()->after('asuransi_kegiatan');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa_profiles', function (Blueprint $table) {
            $table->dropColumn(['asuransi_kegiatan', 'link_bukti_asuransi']);
        });
    }
};
