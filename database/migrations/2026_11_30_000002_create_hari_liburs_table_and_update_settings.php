<?php

use App\Models\Pengaturan;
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
        if (!Schema::hasTable('hari_liburs')) {
            Schema::create('hari_liburs', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->string('keterangan');
                $table->timestamps();
            });
        }

        // Idempotent update pengaturan presensi
        Pengaturan::set('presensi.jam_masuk_batas', '07:30', 'string', 'presensi');
        Pengaturan::set('presensi.toleransi_detik', 15, 'int', 'presensi');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hari_liburs');
    }
};
