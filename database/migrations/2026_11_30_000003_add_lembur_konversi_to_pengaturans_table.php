<?php

use App\Models\Pengaturan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Pengaturan::updateOrCreate(
            ['key' => 'presensi.lembur_rasio_konversi'],
            [
                'value' => '1',
                'type' => 'float',
                'group' => 'presensi',
            ]
        );

        Pengaturan::updateOrCreate(
            ['key' => 'presensi.lembur_min_sesi'],
            [
                'value' => '1',
                'type' => 'int',
                'group' => 'presensi',
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Pengaturan::whereIn('key', [
            'presensi.lembur_rasio_konversi',
            'presensi.lembur_min_sesi',
        ])->delete();
    }
};
