<?php

namespace Tests\Feature;

use App\Enums\StatusMagang;
use App\Enums\StatusPerizinan;
use App\Enums\StatusPresensi;
use App\Models\Magang;
use App\Models\Perizinan;
use App\Models\Presensi;
use App\Models\PresensiLembur;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MahasiswaDashboardMetricsAndPieChartTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'mahasiswa', 'guard_name' => 'web']);
        $this->mahasiswa = User::factory()->create(['name' => 'Siti Data']);
        $this->mahasiswa->assignRole('mahasiswa');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_displays_work_hour_deficit_and_attendance_pie_chart_accurately(): void
    {
        // Tetapkan hari ini Senin 2026-12-07 09:00 WIB (hari berjalan tidak dihitung alpa; evaluasi 2026-12-01..2026-12-04)
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 9, 0, 0, 'Asia/Jakarta'));

        Magang::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal_mulai' => '2026-12-01', // Selasa
            'tanggal_selesai' => '2026-12-31',
            'status' => StatusMagang::Active,
        ]);

        // 2026-12-01 (Selasa): Tepat waktu (07:20:00 <= 07:30:15)
        Presensi::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => '2026-12-01',
            'jam_masuk' => '07:20:00',
            'status' => StatusPresensi::Hadir,
        ]);

        // 2026-12-02 (Rabu): Terlambat tepat 30 menit dari 07:30:15 (08:00:15)
        Presensi::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => '2026-12-02',
            'jam_masuk' => '08:00:15',
            'status' => StatusPresensi::Terlambat,
        ]);

        // 2026-12-03 (Kamis): Izin disetujui -> tidak dihitung kekurangan jam kerja
        Perizinan::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal_mulai' => '2026-12-03',
            'tanggal_selesai' => '2026-12-03',
            'alasan' => 'Keperluan kampus',
            'status' => StatusPerizinan::Approved,
        ]);

        // 2026-12-04 (Jumat): Tanpa presensi & tanpa izin -> 1 hari alpa = 7 jam 30 menit (27.000 detik)
        // Lembur selesai + bukti 60 menit (3.600 detik kompensasi)
        PresensiLembur::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => '2026-12-02',
            'tim' => 'IPDS',
            'alasan' => 'Finalisasi tabel survei',
            'waktu_mulai' => '2026-12-02 16:30:00',
            'waktu_selesai' => '2026-12-02 17:30:00',
            'durasi_menit' => 60,
            'link_bukti_foto' => 'https://drive.google.com/file/d/contoh',
            'status' => 'selesai',
        ]);

        // Total kekurangan: 27.000 (1 hari) + 1.800 (30 menit terlambat) - 3.600 (1 jam lembur) = 25.200 detik = 7 jam
        $response = $this->actingAs($this->mahasiswa)->get(route('mahasiswa.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Presentase Kehadiran');
        $response->assertSee('50%');
        $response->assertSee('Jumlah Kekurangan Jam Kerja');
        $response->assertSee('Statistik Kehadiran');
        $response->assertSee('presensiPieChart', false);

        $response->assertViewHas('persentaseKehadiran', function (array $kehadiran) {
            return $kehadiran['hari_hadir'] === 2
                && $kehadiran['hari_izin'] === 1
                && $kehadiran['hari_tidak_hadir'] === 1
                && $kehadiran['hari_kerja'] === 4
                && $kehadiran['persentase'] === 50.0;
        });

        $response->assertViewHas('kekuranganJamKerja', function (array $kekurangan) {
            return $kekurangan['hari_tidak_hadir'] === 1
                && $kekurangan['terlambat_detik'] === 1800
                && $kekurangan['dikompensasi_detik'] === 3600
                && $kekurangan['total_detik'] === 25200
                && $kekurangan['label'] === '7 jam';
        });

        $response->assertViewHas('presensiPieData', function (array $pie) {
            return $pie['tepat_waktu'] === 1
                && $pie['terlambat'] === 1
                && $pie['total'] === 2
                && $pie['persen_tepat_waktu'] === 50.0
                && $pie['persen_terlambat'] === 50.0;
        });

        $response->assertSee('7 jam');
        $response->assertSee('Tepat Waktu');
        $response->assertSee('Terlambat');
    }

    public function test_dashboard_handles_zero_presensi_and_zero_deficit_cleanly(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 9, 0, 0, 'Asia/Jakarta'));

        Magang::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-31',
            'status' => StatusMagang::Active,
        ]);

        $response = $this->actingAs($this->mahasiswa)->get(route('mahasiswa.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Presentase Kehadiran');
        $response->assertSee('0%');
        $response->assertSee('0 jam (Tertib)');
        $response->assertSee('Belum Ada Riwayat Presensi');
    }
}
