<?php

namespace Tests\Feature;

use App\Models\MahasiswaProfile;
use App\Models\Presensi;
use App\Models\PresensiLembur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PresensiLemburDanRekapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'admin']);
        Role::create(['name' => 'super_user']);
        Role::create(['name' => 'mahasiswa']);
        Role::create(['name' => 'pendaftar']);
    }

    public function test_mahasiswa_dapat_memulai_dan_menyelesaikan_presensi_lembur(): void
    {
        $mahasiswa = User::factory()->create();
        $mahasiswa->assignRole('mahasiswa');
        MahasiswaProfile::create([
            'user_id' => $mahasiswa->id,
            'nim' => '12345678',
            'universitas' => 'Universitas Indonesia',
            'jurusan' => 'Statistika',
            'no_hp' => '081234567890',
        ]);

        // 1. Mahasiswa membuka halaman presensi lembur
        $response = $this->actingAs($mahasiswa)->get(route('mahasiswa.presensi-lembur.index'));
        $response->assertOk();

        // 2. Mahasiswa memulai lembur
        $postMulai = $this->actingAs($mahasiswa)->post(route('mahasiswa.presensi-lembur.mulai'), [
            'tim' => 'Distribusi',
            'alasan' => 'Penyelesaian verifikasi anomali data survei BPS',
        ]);
        $postMulai->assertRedirect();

        $this->assertDatabaseHas('presensi_lemburs', [
            'user_id' => $mahasiswa->id,
            'tim' => 'Distribusi',
            'status' => 'aktif',
        ]);

        $lembur = PresensiLembur::where('user_id', $mahasiswa->id)->first();
        $this->assertNotNull($lembur);

        // 3. Mahasiswa presensi selesai lembur dengan wajib menyertakan link Google Drive bukti foto
        $postSelesai = $this->actingAs($mahasiswa)->post(route('mahasiswa.presensi-lembur.selesai', $lembur), [
            'link_bukti_foto' => 'https://drive.google.com/file/d/sample-lembur/view',
        ]);
        $postSelesai->assertRedirect();

        $lembur->refresh();
        $this->assertEquals('selesai', $lembur->status);
        $this->assertEquals('https://drive.google.com/file/d/sample-lembur/view', $lembur->link_bukti_foto);
        $this->assertNotNull($lembur->waktu_selesai);
    }

    public function test_admin_dapat_melihat_dan_mengekspor_presensi_lembur(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $mahasiswa = User::factory()->create();
        $mahasiswa->assignRole('mahasiswa');
        MahasiswaProfile::create([
            'user_id' => $mahasiswa->id,
            'nim' => '87654321',
            'universitas' => 'ITS',
            'jurusan' => 'Sistem Informasi',
            'no_hp' => '081298765432',
        ]);

        PresensiLembur::create([
            'user_id' => $mahasiswa->id,
            'tanggal' => now()->toDateString(),
            'tim' => 'POTIK',
            'alasan' => 'Maintenance sistem server dan jaringan BPS',
            'waktu_mulai' => now()->subHours(2),
            'waktu_selesai' => now(),
            'durasi_menit' => 120,
            'link_bukti_foto' => 'https://drive.google.com/drive/folders/sample',
            'status' => 'selesai',
        ]);

        // Akses halaman tabel lembur admin
        $response = $this->actingAs($admin)->get(route('admin.presensi.lembur'));
        $response->assertOk();
        $response->assertSee('POTIK');
        $response->assertSee('Maintenance sistem server');

        // Export data lembur
        $exportResponse = $this->actingAs($admin)->get(route('admin.presensi.lembur.export'));
        $exportResponse->assertOk();
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $exportResponse->headers->get('Content-Type'));
    }

    public function test_admin_dapat_mengekspor_presensi_dengan_format_khusus_dan_lembur(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $mahasiswa = User::factory()->create(['name' => 'Intan Permata']);
        $mahasiswa->assignRole('mahasiswa');
        MahasiswaProfile::create([
            'user_id' => $mahasiswa->id,
            'nim' => '2024001',
            'universitas' => 'Universitas Airlangga',
            'jurusan' => 'Matematika',
            'no_hp' => '081333444555',
        ]);

        Presensi::create([
            'user_id' => $mahasiswa->id,
            'tanggal' => now()->toDateString(),
            'jam_masuk' => '07:25:00',
            'jam_pulang' => '16:30:00',
            'menit_terlambat' => 0,
            'status' => 'hadir',
            'tipe_presensi' => 'kantor',
        ]);

        PresensiLembur::create([
            'user_id' => $mahasiswa->id,
            'tanggal' => now()->toDateString(),
            'tim' => 'Sosial',
            'alasan' => 'Rapat koordinasi sensus tambahan',
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now(),
            'durasi_menit' => 60,
            'link_bukti_foto' => 'https://drive.google.com/file/d/bukti-123',
            'status' => 'selesai',
        ]);

        // Export presensi mahasiswa terpilih dengan opsi termasuk_lembur
        $exportResponse = $this->actingAs($admin)->get(route('admin.presensi.export', [
            'user_id' => $mahasiswa->id,
            'termasuk_lembur' => 1,
        ]));

        $exportResponse->assertOk();
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $exportResponse->headers->get('Content-Type'));
    }

    public function test_admin_dan_superuser_dapat_export_rekap_kehadiran_resmi_satu_dan_semua_mahasiswa(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $superuser = User::factory()->create();
        $superuser->assignRole('super_user');

        $mhs1 = User::factory()->create(['name' => 'Intan Permata']);
        $mhs1->assignRole('mahasiswa');
        MahasiswaProfile::create([
            'user_id' => $mhs1->id,
            'nim' => '2024001',
            'universitas' => 'UNAIR',
            'jurusan' => 'Matematika',
            'no_hp' => '0811111111',
        ]);

        $mhs2 = User::factory()->create(['name' => 'Budi Santoso']);
        $mhs2->assignRole('mahasiswa');
        MahasiswaProfile::create([
            'user_id' => $mhs2->id,
            'nim' => '2024002',
            'universitas' => 'ITS',
            'jurusan' => 'Statistika',
            'no_hp' => '0822222222',
        ]);

        // Presensi mhs1 (tepat waktu <= 07:30:15)
        Presensi::create([
            'user_id' => $mhs1->id,
            'tanggal' => '2026-11-02',
            'jam_masuk' => '07:20:00',
            'jam_pulang' => '16:30:00',
            'status' => 'hadir',
            'tipe_presensi' => 'kantor',
        ]);

        // Presensi mhs1 terlambat (> 07:30:15)
        Presensi::create([
            'user_id' => $mhs1->id,
            'tanggal' => '2026-11-03',
            'jam_masuk' => '07:48:15',
            'jam_pulang' => '16:45:00',
            'status' => 'terlambat',
            'tipe_presensi' => 'kantor',
        ]);

        // 1. Admin export rekap kehadiran 1 mahasiswa
        $resSingle = $this->actingAs($admin)->get(route('admin.presensi.export-rekap', [
            'user_id' => $mhs1->id,
            'bulan'   => '2026-11',
        ]));
        $resSingle->assertOk();
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $resSingle->headers->get('Content-Type'));
        $this->assertStringContainsString('Rekap_Kehadiran_Intan_Permata', $resSingle->headers->get('Content-Disposition'));

        // 2. Admin export rekap kehadiran SEMUA mahasiswa
        $resAll = $this->actingAs($admin)->get(route('admin.presensi.export-rekap', [
            'bulan' => '2026-11',
        ]));
        $resAll->assertOk();
        $this->assertStringContainsString('Rekap_Kehadiran_Semua', $resAll->headers->get('Content-Disposition'));

        // 3. Superuser export rekap kehadiran
        $resSuper = $this->actingAs($superuser)->get(route('superuser.presensi.export-rekap', [
            'user_id' => $mhs1->id,
            'bulan'   => '2026-11',
        ]));
        $resSuper->assertOk();
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $resSuper->headers->get('Content-Type'));
    }

    public function test_aturan_batas_terlambat_presensi_service(): void
    {
        $service = app(\App\Services\PresensiService::class);

        $this->assertEquals('07:30', $service->getJamMasukBatas());
        $this->assertEquals(15, $service->getToleransiDetik());
        $this->assertEquals('07:30:15', $service->getBatasEfektifString());

        // Datang <= 07:30:15 -> Tepat Waktu ('hadir')
        $this->assertEquals('hadir', $service->hitungStatusMasuk('07:30:15'));
        $this->assertEquals('Tepat Waktu', $service->labelStatusMasuk('07:30:15'));
        $this->assertEquals('hadir', $service->hitungStatusMasuk('07:25:00'));

        // Datang > 07:30:15 -> Terlambat ('terlambat')
        $this->assertEquals('terlambat', $service->hitungStatusMasuk('07:30:16'));
        $this->assertEquals('Terlambat', $service->labelStatusMasuk('07:30:16'));
        $this->assertEquals('terlambat', $service->hitungStatusMasuk('07:48:15'));

        // Selisih keterlambatan
        $parts = $service->hitungKeterlambatanParts('07:48:15');
        $this->assertEquals(0, $parts['jam']);
        $this->assertEquals(18, $parts['menit']);
        $this->assertEquals(0, $parts['detik']);
    }

    public function test_superuser_dapat_mengisi_rangkuman_nilai_dan_wawancara(): void
    {
        $superuser = User::factory()->create();
        $superuser->assignRole('super_user');

        $mahasiswa = User::factory()->create();
        $mahasiswa->assignRole('mahasiswa');
        $profile = MahasiswaProfile::create([
            'user_id' => $mahasiswa->id,
            'nim' => '99887766',
            'universitas' => 'Universitas Brawijaya',
            'jurusan' => 'Statistika Terapan',
            'no_hp' => '081234123412',
        ]);

        $response = $this->actingAs($superuser)->patch(route('superuser.mahasiswa.rangkuman.update', $mahasiswa), [
            'nilai_rangkuman' => 88.5,
            'catatan_wawancara' => 'Kemampuan analisis statistik dan komunikasi sangat baik saat wawancara.',
        ]);

        $response->assertRedirect();
        $profile->refresh();
        $this->assertEquals(88.5, (float) $profile->nilai_rangkuman);
        $this->assertEquals('Kemampuan analisis statistik dan komunikasi sangat baik saat wawancara.', $profile->catatan_wawancara);
    }

    public function test_export_rekap_kehadiran_terintegrasi_rekap_lembur_dan_konversi(): void
    {
        $presensiService = app(\App\Services\PresensiService::class);
        $this->assertEquals(1.0, $presensiService->getLemburRasioKonversi());
        $this->assertEquals(1, $presensiService->getLemburMinSesi());

        $mahasiswa = User::factory()->create(['name' => 'Intan Permata Sari']);
        $mahasiswa->assignRole('mahasiswa');
        MahasiswaProfile::create([
            'user_id' => $mahasiswa->id,
            'nim' => '2024007',
            'universitas' => 'UNAIR',
            'jurusan' => 'Statistika',
            'no_hp' => '081234567897',
        ]);

        // Buat data presensi (1 hari tepat waktu, 1 hari terlambat)
        Presensi::create([
            'user_id' => $mahasiswa->id,
            'tanggal' => '2026-11-02',
            'jam_masuk' => '07:20:00',
            'jam_pulang' => '16:30:00',
            'status' => 'hadir',
            'tipe_presensi' => 'kantor',
        ]);

        Presensi::create([
            'user_id' => $mahasiswa->id,
            'tanggal' => '2026-11-03',
            'jam_masuk' => '09:13:15',
            'jam_pulang' => '16:30:00',
            'status' => 'terlambat',
            'tipe_presensi' => 'kantor',
        ]);

        // 4 sesi lembur selesai dan memiliki tautan bukti (total 600 menit = 10 jam)
        PresensiLembur::create([
            'user_id' => $mahasiswa->id,
            'tanggal' => '2026-11-06',
            'tim' => 'Distribusi',
            'alasan' => 'Olah data survei',
            'waktu_mulai' => '2026-11-06 17:00:00',
            'waktu_selesai' => '2026-11-06 19:30:00',
            'durasi_menit' => 150,
            'link_bukti_foto' => 'https://drive.google.com/file/d/bukti-1',
            'status' => 'selesai',
        ]);

        PresensiLembur::create([
            'user_id' => $mahasiswa->id,
            'tanggal' => '2026-11-12',
            'tim' => 'IPDS',
            'alasan' => 'Input data',
            'waktu_mulai' => '2026-11-12 17:00:00',
            'waktu_selesai' => '2026-11-12 20:00:00',
            'durasi_menit' => 180,
            'link_bukti_foto' => 'https://drive.google.com/file/d/bukti-2',
            'status' => 'selesai',
        ]);

        PresensiLembur::create([
            'user_id' => $mahasiswa->id,
            'tanggal' => '2026-11-18',
            'tim' => 'Sosial',
            'alasan' => 'Verifikasi',
            'waktu_mulai' => '2026-11-18 17:15:00',
            'waktu_selesai' => '2026-11-18 19:45:00',
            'durasi_menit' => 150,
            'link_bukti_foto' => 'https://drive.google.com/file/d/bukti-3',
            'status' => 'selesai',
        ]);

        PresensiLembur::create([
            'user_id' => $mahasiswa->id,
            'tanggal' => '2026-11-25',
            'tim' => 'Neraca',
            'alasan' => 'Rekap data neraca',
            'waktu_mulai' => '2026-11-25 17:00:00',
            'waktu_selesai' => '2026-11-25 19:00:00',
            'durasi_menit' => 120,
            'link_bukti_foto' => 'https://drive.google.com/file/d/bukti-4',
            'status' => 'selesai',
        ]);

        // 1 sesi aktif / belum selesai (tidak boleh dihitung)
        PresensiLembur::create([
            'user_id' => $mahasiswa->id,
            'tanggal' => '2026-11-27',
            'tim' => 'POTIK',
            'alasan' => 'Maintenance web',
            'waktu_mulai' => '2026-11-27 17:00:00',
            'waktu_selesai' => null,
            'durasi_menit' => 0,
            'link_bukti_foto' => null,
            'status' => 'aktif',
        ]);

        $exportService = app(\App\Services\ExportRekapService::class);
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Intan');

        $exportService->buildRekapKehadiranSheet(
            $sheet,
            $mahasiswa,
            false,
            null,
            null,
            '2026-11-02',
            '2026-11-27'
        );

        \PhpOffice\PhpSpreadsheet\Calculation\Calculation::getInstance($spreadsheet)->disableCalculationCache();

        // 1. Verifikasi Jumlah Sesi Lembur dihitung = 4
        $this->assertEquals(4, $sheet->getCell('V24')->getCalculatedValue());

        // 2. Verifikasi Total Durasi Lembur = 600 menit dan 10 jam
        $this->assertEquals(600, $sheet->getCell('V25')->getCalculatedValue());
        $this->assertEquals(10, $sheet->getCell('X25')->getCalculatedValue());

        // 3. Verifikasi Jam Lembur Terkonversi = 10
        $this->assertEquals(10, $sheet->getCell('V28')->getCalculatedValue());

        // 4. Verifikasi sesi ke-5 pada tabel bertatus 'Belum selesai'
        $this->assertEquals('Belum selesai', $sheet->getCell('Z40')->getValue());

        // 5. Verifikasi tidak ada error rumus di seluruh sheet
        $errorCount = 0;
        foreach ($sheet->getRowIterator() as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(true);
            foreach ($cellIterator as $cell) {
                if ($cell->isFormula()) {
                    $calc = $cell->getCalculatedValue();
                    if (is_string($calc) && str_starts_with($calc, '#')) {
                        $errorCount++;
                    }
                }
            }
        }
        $this->assertEquals(0, $errorCount, 'Ditemukan error rumus formula pada sheet Rekap Kehadiran');
    }

    public function test_superuser_dapat_melihat_dan_mengekspor_presensi_reguler_dan_lembur(): void
    {
        $superUser = User::factory()->create();
        $superUser->assignRole('super_user');

        $mahasiswa = User::factory()->create(['name' => 'Fajar Nugraha']);
        $mahasiswa->assignRole('mahasiswa');
        MahasiswaProfile::create([
            'user_id' => $mahasiswa->id,
            'nim' => '2024099',
            'universitas' => 'ITS',
            'jurusan' => 'Informatika',
            'no_hp' => '081234567899',
        ]);

        Presensi::create([
            'user_id' => $mahasiswa->id,
            'tanggal' => now()->toDateString(),
            'jam_masuk' => '07:25:00',
            'jam_pulang' => '17:00:00',
            'status' => 'hadir',
            'tipe_presensi' => 'kantor',
        ]);

        PresensiLembur::create([
            'user_id' => $mahasiswa->id,
            'tanggal' => now()->toDateString(),
            'tim' => 'POTIK',
            'alasan' => 'Deployment aplikasi SiBook v5',
            'waktu_mulai' => now()->subHours(2),
            'waktu_selesai' => now(),
            'durasi_menit' => 120,
            'link_bukti_foto' => 'https://drive.google.com/sample',
            'status' => 'selesai',
        ]);

        // 1. Superuser akses presensi reguler
        $respReguler = $this->actingAs($superUser)->get(route('superuser.presensi.index'));
        $respReguler->assertOk();
        $respReguler->assertSee('Presensi Reguler');
        $respReguler->assertSee('Presensi Lembur');
        $respReguler->assertSee('Fajar Nugraha');

        // 2. Superuser akses presensi lembur
        $respLembur = $this->actingAs($superUser)->get(route('superuser.presensi.lembur'));
        $respLembur->assertOk();
        $respLembur->assertSee('Presensi Reguler');
        $respLembur->assertSee('Presensi Lembur');
        $respLembur->assertSee('Deployment aplikasi SiBook v5');

        // 3. Superuser ekspor presensi lembur
        $respExportLembur = $this->actingAs($superUser)->get(route('superuser.presensi.lembur.export'));
        $respExportLembur->assertOk();
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $respExportLembur->headers->get('Content-Type'));

        // 4. Superuser ekspor rekap presensi (.xlsx)
        $respExportRekap = $this->actingAs($superUser)->get(route('superuser.presensi.export-rekap'));
        $respExportRekap->assertOk();
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $respExportRekap->headers->get('Content-Type'));
    }
}
