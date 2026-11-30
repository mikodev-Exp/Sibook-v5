<?php

namespace Database\Seeders;

use App\Models\HariLibur;
use Illuminate\Database\Seeder;

class HariLiburSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $holidays = [
            // 2026
            ['tanggal' => '2026-01-01', 'keterangan' => 'Tahun Baru 2026 Masehi'],
            ['tanggal' => '2026-01-16', 'keterangan' => 'Isra Miraj Nabi Muhammad SAW'],
            ['tanggal' => '2026-01-17', 'keterangan' => 'Cuti Bersama Isra Miraj'],
            ['tanggal' => '2026-02-17', 'keterangan' => 'Tahun Baru Imlek 2577 Kongzili'],
            ['tanggal' => '2026-03-19', 'keterangan' => 'Cuti Bersama Idul Fitri 1447 H'],
            ['tanggal' => '2026-03-20', 'keterangan' => 'Hari Raya Nyepi / Idul Fitri 1447 H'],
            ['tanggal' => '2026-03-21', 'keterangan' => 'Hari Raya Idul Fitri 1447 H'],
            ['tanggal' => '2026-03-22', 'keterangan' => 'Cuti Bersama Idul Fitri 1447 H'],
            ['tanggal' => '2026-03-23', 'keterangan' => 'Cuti Bersama Idul Fitri 1447 H'],
            ['tanggal' => '2026-04-02', 'keterangan' => 'Wafat Yesus Kristus'],
            ['tanggal' => '2026-04-05', 'keterangan' => 'Hari Paskah'],
            ['tanggal' => '2026-05-01', 'keterangan' => 'Hari Buruh Internasional'],
            ['tanggal' => '2026-05-02', 'keterangan' => 'Cuti Bersama Hari Raya Waisak'],
            ['tanggal' => '2026-05-03', 'keterangan' => 'Hari Raya Waisak 2570 BE'],
            ['tanggal' => '2026-05-14', 'keterangan' => 'Kenaikan Yesus Kristus'],
            ['tanggal' => '2026-05-27', 'keterangan' => 'Hari Raya Idul Adha 1447 H'],
            ['tanggal' => '2026-06-01', 'keterangan' => 'Hari Lahir Pancasila'],
            ['tanggal' => '2026-06-17', 'keterangan' => 'Tahun Baru Islam 1448 H'],
            ['tanggal' => '2026-08-17', 'keterangan' => 'Proklamasi Kemerdekaan RI'],
            ['tanggal' => '2026-08-25', 'keterangan' => 'HARI LIBUR (Cuti Bersama Maulid Nabi)'],
            ['tanggal' => '2026-08-26', 'keterangan' => 'Maulid Nabi Muhammad SAW'],
            ['tanggal' => '2026-12-25', 'keterangan' => 'Kelahiran Yesus Kristus (Natal)'],
            ['tanggal' => '2026-12-26', 'keterangan' => 'Cuti Bersama Natal'],
            ['tanggal' => '2026-12-31', 'keterangan' => 'Cuti Bersama Tahun Baru'],
        ];

        foreach ($holidays as $h) {
            HariLibur::updateOrCreate(
                ['tanggal' => $h['tanggal']],
                ['keterangan' => $h['keterangan']]
            );
        }
    }
}
