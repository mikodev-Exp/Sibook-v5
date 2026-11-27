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
}
