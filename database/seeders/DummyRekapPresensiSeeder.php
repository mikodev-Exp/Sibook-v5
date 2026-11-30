<?php

namespace Database\Seeders;

use App\Enums\StatusMagang;
use App\Enums\StatusPresensi;
use App\Models\Magang;
use App\Models\MahasiswaProfile;
use App\Models\Perizinan;
use App\Models\Presensi;
use App\Models\PresensiLembur;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DummyRekapPresensiSeeder extends Seeder
{
    public function run(): void
    {
        // Pastikan role mahasiswa ada
        Role::firstOrCreate(['name' => 'mahasiswa']);

        // 1. Data Mahasiswa yang akan di-generate presensinya
        $mahasiswaList = [
            [
                'email'           => 'jasel0605@gmail.com',
                'name'            => 'jasel',
                'nim'             => '22081010045',
                'universitas'     => 'Universitas Indonesia',
                'program_studi'   => 'Statistika Terapan',
                'no_hp'           => '0821113344566',
                'asuransi'        => 'BPJS Kesehatan (Pemerintah)',
                'link_asuransi'   => 'https://drive.google.com/file/d/sample_asuransi_jasel/view',
                'nilai_rangkuman' => 89.5,
                'catatan_wawancara' => 'Kandidat memiliki penguasaan analisis kuantitatif dan tools statistik yang sangat matang.',
            ],
            [
                'email'           => 'taringnabil@gmail.com',
                'name'            => 'betty',
                'nim'             => '22081010088',
                'universitas'     => 'Universitas Airlangga',
                'program_studi'   => 'Sistem Informasi',
                'no_hp'           => '081234567891',
                'asuransi'        => 'Asuransi Sinarmas (Swasta)',
                'link_asuransi'   => 'https://drive.google.com/file/d/sample_asuransi_betty/view',
                'nilai_rangkuman' => 86.0,
                'catatan_wawancara' => 'Sangat proaktif dalam koordinasi tim dan pengelolaan data teknis.',
            ],
            [
                'email'           => 'intan.permata@gmail.com',
                'name'            => 'Intan Permata Sari',
                'nim'             => '22081010105',
                'universitas'     => 'Institut Teknologi Sepuluh Nopember',
                'program_studi'   => 'Sains Data',
                'no_hp'           => '081333444555',
                'asuransi'        => 'BPJS Ketenagakerjaan & Kesehatan (Pemerintah)',
                'link_asuransi'   => 'https://drive.google.com/file/d/sample_asuransi_intan/view',
                'nilai_rangkuman' => 92.0,
                'catatan_wawancara' => 'Kandidat unggul dalam pengolahan machine learning dan dashboard visualisasi survei BPS.',
            ],
        ];

        foreach ($mahasiswaList as $mData) {
            $user = User::firstOrCreate(
                ['email' => $mData['email']],
                [
                    'name'     => $mData['name'],
                    'password' => Hash::make('password123'),
                ]
            );

            if (!$user->hasRole('mahasiswa')) {
                $user->assignRole('mahasiswa');
            }

            // Update atau Create Mahasiswa Profile
            MahasiswaProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nim'               => $mData['nim'],
                    'universitas'       => $mData['universitas'],
                    'program_studi'     => $mData['program_studi'],
                    'jurusan'           => $mData['program_studi'],
                    'no_hp'             => $mData['no_hp'],
                    'asuransi_kegiatan' => $mData['asuransi'],
                    'link_bukti_asuransi' => $mData['link_asuransi'],
                    'nilai_rangkuman'   => $mData['nilai_rangkuman'],
                    'catatan_wawancara' => $mData['catatan_wawancara'],
                ]
            );

            // Update atau Create Periode Magang
            Magang::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'tanggal_mulai'   => '2026-08-01',
                    'tanggal_selesai' => '2026-12-31',
                    'status'          => StatusMagang::Active,
                ]
            );

            // Hapus presensi & lembur lama user ini agar data rapi dan tidak duplikat
            Presensi::where('user_id', $user->id)->delete();
            PresensiLembur::where('user_id', $user->id)->delete();
            Perizinan::where('user_id', $user->id)->delete();

            // 2. Generate Data Presensi Harian (Bulan November 2026: 2 Nov s/d 27 Nov)
            $startDate = Carbon::create(2026, 11, 2);
            $endDate = Carbon::create(2026, 11, 27);

            $currentDate = $startDate->copy();
            $dayIndex = 0;

            while ($currentDate->lte($endDate)) {
                // Hanya hari kerja (Senin - Jumat)
                if (!$currentDate->isWeekend()) {
                    $dayIndex++;
                    $tglString = $currentDate->toDateString();

                    // Skenario variasi presensi:
                    // Hari ke-5: Izin
                    // Hari ke-8: Terlambat 18 menit (datang 07:48)
                    // Hari ke-12: Terlambat 35 menit (datang 08:05)
                    // Hari ke-15: Terlambat 60 menit (datang 08:30)
                    // Hari ke-18: Hadir tapi lupa checkout sore (jam_pulang = null)
                    // Hari lainnya: Hadir tepat waktu (datang antara 07:10 s/d 07:28, pulang 16:30 s/d 17:05)

                    if ($dayIndex === 5) {
                        // Izin
                        Presensi::create([
                            'user_id'       => $user->id,
                            'tanggal'       => $tglString,
                            'jam_masuk'     => null,
                            'jam_pulang'    => null,
                            'status'        => StatusPresensi::Izin,
                            'keterangan'    => 'Menghadiri sidang seminar proposal kampus',
                            'tipe_presensi' => 'kantor',
                        ]);

                        Perizinan::create([
                            'user_id'        => $user->id,
                            'alasan'         => 'Menghadiri sidang seminar proposal kampus',
                            'url_bukti'      => null,
                            'tanggal_mulai'  => $tglString,
                            'tanggal_selesai'=> $tglString,
                            'status'         => 'approved',
                        ]);
                    } elseif ($dayIndex === 8) {
                        // Terlambat 18 menit
                        Presensi::create([
                            'user_id'       => $user->id,
                            'tanggal'       => $tglString,
                            'jam_masuk'     => '07:48:15',
                            'jam_pulang'    => '16:45:00',
                            'lat_masuk'     => -7.2575,
                            'lng_masuk'     => 112.7521,
                            'jarak_masuk_m' => 45.0,
                            'status'        => StatusPresensi::Terlambat,
                            'tipe_presensi' => 'kantor',
                            'keterangan'    => 'Kendala lalu lintas pagi',
                        ]);
                    } elseif ($dayIndex === 12) {
                        // Terlambat 35 menit
                        Presensi::create([
                            'user_id'       => $user->id,
                            'tanggal'       => $tglString,
                            'jam_masuk'     => '08:05:30',
                            'jam_pulang'    => '17:00:10',
                            'lat_masuk'     => -7.2574,
                            'lng_masuk'     => 112.7522,
                            'jarak_masuk_m' => 52.0,
                            'status'        => StatusPresensi::Terlambat,
                            'tipe_presensi' => 'kantor',
                            'keterangan'    => 'Ban kendaraan bocor saat perjalanan',
                        ]);
                    } elseif ($dayIndex === 15) {
                        // Terlambat 60 menit
                        Presensi::create([
                            'user_id'       => $user->id,
                            'tanggal'       => $tglString,
                            'jam_masuk'     => '08:30:00',
                            'jam_pulang'    => '17:15:20',
                            'lat_masuk'     => -7.2576,
                            'lng_masuk'     => 112.7519,
                            'jarak_masuk_m' => 38.0,
                            'status'        => StatusPresensi::Terlambat,
                            'tipe_presensi' => 'kantor',
                            'keterangan'    => 'Hujan deras dan banjir area rute',
                        ]);
                    } elseif ($dayIndex === 18) {
                        // Lupa checkout sore
                        Presensi::create([
                            'user_id'       => $user->id,
                            'tanggal'       => $tglString,
                            'jam_masuk'     => '07:20:00',
                            'jam_pulang'    => null,
                            'lat_masuk'     => -7.2575,
                            'lng_masuk'     => 112.7520,
                            'jarak_masuk_m' => 25.0,
                            'status'        => StatusPresensi::Hadir,
                            'tipe_presensi' => 'kantor',
                            'keterangan'    => 'Tidak melakukan presensi pulang',
                        ]);
                    } else {
                        // Hadir Tepat Waktu normal
                        $menitMasuk = str_pad(rand(10, 25), 2, '0', STR_PAD_LEFT);
                        $detikMasuk = str_pad(rand(10, 50), 2, '0', STR_PAD_LEFT);
                        $jamMasuk = "07:{$menitMasuk}:{$detikMasuk}";

                        $menitPulang = str_pad(rand(30, 55), 2, '0', STR_PAD_LEFT);
                        $detikPulang = str_pad(rand(10, 50), 2, '0', STR_PAD_LEFT);
                        $jamPulang = "16:{$menitPulang}:{$detikPulang}";

                        Presensi::create([
                            'user_id'       => $user->id,
                            'tanggal'       => $tglString,
                            'jam_masuk'     => $jamMasuk,
                            'jam_pulang'    => $jamPulang,
                            'lat_masuk'     => -7.2575,
                            'lng_masuk'     => 112.7521,
                            'jarak_masuk_m' => rand(15, 60),
                            'lat_pulang'    => -7.2575,
                            'lng_pulang'    => 112.7521,
                            'jarak_pulang_m'=> rand(15, 60),
                            'status'        => StatusPresensi::Hadir,
                            'tipe_presensi' => 'kantor',
                            'keterangan'    => 'Presensi harian kantor BPS',
                        ]);
                    }
                }
                $currentDate->addDay();
            }

            // 3. Generate Data Presensi Lembur Mahasiswa
            $lemburEntries = [
                [
                    'tanggal'       => '2026-11-06',
                    'tim'           => 'Distribusi',
                    'alasan'        => 'Penyelesaian dan rekonsiliasi data survei harga konsumen BPS',
                    'waktu_mulai'   => '2026-11-06 17:00:00',
                    'waktu_selesai' => '2026-11-06 19:30:00',
                    'durasi_menit'  => 150,
                    'link_bukti'    => 'https://drive.google.com/file/d/1_dummy_lembur_distribusi_01/view',
                    'status'        => 'selesai',
                ],
                [
                    'tanggal'       => '2026-11-12',
                    'tim'           => 'IPDS',
                    'alasan'        => 'Maintenance infrastruktur database dan sinkronisasi server statistik publikasi',
                    'waktu_mulai'   => '2026-11-12 17:00:00',
                    'waktu_selesai' => '2026-11-12 20:00:00',
                    'durasi_menit'  => 180,
                    'link_bukti'    => 'https://drive.google.com/file/d/1_dummy_lembur_ipds_02/view',
                    'status'        => 'selesai',
                ],
                [
                    'tanggal'       => '2026-11-18',
                    'tim'           => 'Sosial',
                    'alasan'        => 'Penyusunan tabulasi data indikator kesejahteraan rakyat semester II',
                    'waktu_mulai'   => '2026-11-18 17:15:00',
                    'waktu_selesai' => '2026-11-18 19:45:00',
                    'durasi_menit'  => 150,
                    'link_bukti'    => 'https://drive.google.com/file/d/1_dummy_lembur_sosial_03/view',
                    'status'        => 'selesai',
                ],
                [
                    'tanggal'       => '2026-11-25',
                    'tim'           => 'Neraca',
                    'alasan'        => 'Kompilasi tabel Produk Domestik Regional Bruto (PDRB) triwulanan',
                    'waktu_mulai'   => '2026-11-25 17:00:00',
                    'waktu_selesai' => '2026-11-25 19:00:00',
                    'durasi_menit'  => 120,
                    'link_bukti'    => 'https://drive.google.com/file/d/1_dummy_lembur_neraca_04/view',
                    'status'        => 'selesai',
                ],
                [
                    'tanggal'       => '2026-11-27',
                    'tim'           => 'POTIK',
                    'alasan'        => 'Integrasi visualisasi data analitik dashboard BPS',
                    'waktu_mulai'   => '2026-11-27 17:00:00',
                    'waktu_selesai' => null,
                    'durasi_menit'  => null,
                    'link_bukti'    => null,
                    'status'        => 'aktif',
                ],
            ];

            foreach ($lemburEntries as $l) {
                PresensiLembur::create([
                    'user_id'         => $user->id,
                    'tanggal'         => $l['tanggal'],
                    'tim'             => $l['tim'],
                    'alasan'          => $l['alasan'],
                    'waktu_mulai'     => $l['waktu_mulai'],
                    'waktu_selesai'   => $l['waktu_selesai'],
                    'durasi_menit'    => $l['durasi_menit'],
                    'link_bukti_foto' => $l['link_bukti'],
                    'status'          => $l['status'],
                ]);
            }
        }
    }
}
