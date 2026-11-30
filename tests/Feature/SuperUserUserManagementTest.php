<?php

namespace Tests\Feature;

use App\Models\Jurusan;
use App\Models\KelompokKuota;
use App\Models\Magang;
use App\Models\MahasiswaProfile;
use App\Models\Tim;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuperUserUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'super_user']);
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'mahasiswa']);
        Role::create(['name' => 'pendaftar']);

        // Seeder tims
        Tim::create(['nama' => 'Distribusi', 'aktif' => true]);
        Tim::create(['nama' => 'POTIK', 'aktif' => true]);
        Tim::create(['nama' => 'IPDS', 'aktif' => true]);

        // Seeder kelompok kuota & jurusan
        $kelompok = KelompokKuota::create([
            'nama' => 'Sains Data & TI',
            'kuota' => 20,
            'aktif' => 0,
            'urutan' => 1,
            'is_catch_all' => false,
        ]);
        KelompokKuota::create([
            'nama' => 'Lainnya',
            'kuota' => 10,
            'aktif' => 0,
            'urutan' => 99,
            'is_catch_all' => true,
        ]);

        Jurusan::create([
            'nama' => 'Sistem Informasi',
            'kelompok_kuota_id' => $kelompok->id,
        ]);
    }

    public function test_non_superuser_ditolak_mengakses_daftar_maupun_endpoint_profil(): void
    {
        $mahasiswa = User::factory()->create();
        $mahasiswa->assignRole('mahasiswa');

        $targetMahasiswa = User::factory()->create(['name' => 'Peserta A']);
        $targetMahasiswa->assignRole('mahasiswa');

        // Mahasiswa mencoba akses halaman daftar user superuser
        $respList = $this->actingAs($mahasiswa)->get(route('superuser.users.index'));
        $respList->assertStatus(403);

        // Mahasiswa mencoba akses endpoint profil user superuser
        $respShow = $this->actingAs($mahasiswa)->getJson(route('superuser.users.show', $targetMahasiswa));
        $respShow->assertStatus(403);

        // Mahasiswa mencoba update tim via PATCH
        $respUpdate = $this->actingAs($mahasiswa)->patchJson(route('superuser.users.update', $targetMahasiswa), [
            'tim_id' => 1,
        ]);
        $respUpdate->assertStatus(403);

        // Admin juga ditolak (hanya super_user)
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $respAdmin = $this->actingAs($admin)->get(route('superuser.users.index'));
        $respAdmin->assertStatus(403);

        // Guest diredirect ke login
        $this->post(route('logout'));
        $respGuest = $this->get(route('superuser.users.index'));
        $respGuest->assertRedirect(route('login'));
    }

    public function test_superuser_bisa_mengakses_halaman_daftar_dan_melihat_ringkasan(): void
    {
        $superUser = User::factory()->create();
        $superUser->assignRole('super_user');

        $mahasiswa = User::factory()->create(['name' => 'Budi Santoso']);
        $mahasiswa->assignRole('mahasiswa');

        MahasiswaProfile::create([
            'user_id' => $mahasiswa->id,
            'nim' => '2024001',
            'universitas' => 'ITS',
            'program_studi' => 'Sistem Informasi',
        ]);

        Magang::create([
            'user_id' => $mahasiswa->id,
            'tanggal_mulai' => Carbon::today()->subDays(5),
            'tanggal_selesai' => Carbon::today()->addDays(30),
            'status' => 'active',
            'no_surat' => 'B-001/BPS/2026',
        ]);

        $response = $this->actingAs($superUser)->get(route('superuser.users.index'));
        $response->assertOk();
        $response->assertSee('Manajemen Peserta &amp; Alokasi Tim', false);
        $response->assertSee('Budi Santoso');
        $response->assertSee('ITS');
        $response->assertSee('POTIK');
    }

    public function test_superuser_bisa_mengambil_profil_user_tanpa_membocorkan_nilai_internal(): void
    {
        $superUser = User::factory()->create();
        $superUser->assignRole('super_user');

        $mahasiswa = User::factory()->create([
            'name' => 'Citra Lestari',
            'email' => 'citra@example.com',
        ]);
        $mahasiswa->assignRole('mahasiswa');

        MahasiswaProfile::create([
            'user_id' => $mahasiswa->id,
            'nim' => '5026201001',
            'universitas' => 'Universitas Indonesia',
            'program_studi' => 'Sistem Informasi',
            'angkatan' => '2022',
            'jenis_kelamin' => 'Perempuan',
            'no_hp' => '081234567890',
            'nama_dosen_pembimbing' => 'Prof. Dr. Dosen Pembimbing',
            'no_hp_dosen_pembimbing' => '081987654321',
            'username_ig' => '@citralestari',
            'punya_bpjs' => true,
            'asuransi_kegiatan' => true,
            'link_pasfoto' => 'https://example.com/pasfoto.jpg',
            // Data internal yang TIDAK boleh bocor ke response:
            'nilai_rangkuman' => 95,
            'catatan_wawancara' => 'CATATAN RAHASIA WAWANCARA INTERNAL BPS',
        ]);

        $tim = Tim::first();
        Magang::create([
            'user_id' => $mahasiswa->id,
            'tim_id' => $tim->id,
            'tanggal_mulai' => Carbon::today(),
            'tanggal_selesai' => Carbon::today()->addMonths(3),
            'status' => 'active',
            'no_surat' => 'B-100/BPS/2026',
        ]);

        $response = $this->actingAs($superUser)->getJson(route('superuser.users.show', $mahasiswa));
        $response->assertOk();
        $response->assertJson([
            'id' => $mahasiswa->id,
            'name' => 'Citra Lestari',
            'email' => 'citra@example.com',
            'profile' => [
                'nim' => '5026201001',
                'universitas' => 'Universitas Indonesia',
                'program_studi' => 'Sistem Informasi',
                'angkatan' => '2022',
                'nama_dosen_pembimbing' => 'Prof. Dr. Dosen Pembimbing',
            ],
            'magang' => [
                'tim_nama' => $tim->nama,
                'no_surat' => 'B-100/BPS/2026',
            ],
        ]);

        // Verifikasi tidak ada data rahasia/penilaian internal
        $responseJson = $response->json();
        $this->assertArrayNotHasKey('nilai_rangkuman', $responseJson['profile']);
        $this->assertArrayNotHasKey('catatan_wawancara', $responseJson['profile']);
        $this->assertStringNotContainsString('CATATAN RAHASIA WAWANCARA', $response->getContent());
    }

    public function test_superuser_bisa_mengubah_tim_dan_rumpun_jurusan(): void
    {
        $superUser = User::factory()->create();
        $superUser->assignRole('super_user');

        $mahasiswa = User::factory()->create(['name' => 'Dimas Arya']);
        $mahasiswa->assignRole('mahasiswa');

        $profile = MahasiswaProfile::create([
            'user_id' => $mahasiswa->id,
            'nim' => '2024003',
            'universitas' => 'Universitas Airlangga',
            'program_studi' => 'Sistem Informasi',
        ]);

        $magang = Magang::create([
            'user_id' => $mahasiswa->id,
            'tanggal_mulai' => Carbon::today(),
            'tanggal_selesai' => Carbon::today()->addMonths(2),
            'status' => 'active',
            'no_surat' => 'B-200/BPS/2026',
        ]);

        $tim = Tim::where('nama', 'POTIK')->first();
        $jurusan = Jurusan::first();

        $response = $this->actingAs($superUser)->patchJson(route('superuser.users.update', $mahasiswa), [
            'tim_id' => $tim->id,
            'jurusan_id' => $jurusan->id,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'row' => [
                'id' => $mahasiswa->id,
                'tim_id' => $tim->id,
                'tim_nama' => 'POTIK',
                'jurusan_id' => $jurusan->id,
                'jurusan_nama' => $jurusan->nama,
            ],
        ]);

        // Assert database terupdate
        $this->assertDatabaseHas('magangs', [
            'id' => $magang->id,
            'tim_id' => $tim->id,
        ]);

        $this->assertDatabaseHas('mahasiswa_profiles', [
            'id' => $profile->id,
            'jurusan_id' => $jurusan->id,
        ]);
    }

    public function test_patch_dengan_tim_id_tidak_valid_mengembalikan_422_format_json(): void
    {
        $superUser = User::factory()->create();
        $superUser->assignRole('super_user');

        $mahasiswa = User::factory()->create();
        $mahasiswa->assignRole('mahasiswa');

        Magang::create([
            'user_id' => $mahasiswa->id,
            'tanggal_mulai' => Carbon::today(),
            'tanggal_selesai' => Carbon::today()->addMonths(1),
            'status' => 'active',
        ]);

        $response = $this->actingAs($superUser)->patchJson(route('superuser.users.update', $mahasiswa), [
            'tim_id' => 999999, // Tim ID tidak ada di tabel tims
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['tim_id']);
    }

    public function test_patch_tim_pada_user_tanpa_magang_mengembalikan_422_format_json(): void
    {
        $superUser = User::factory()->create();
        $superUser->assignRole('super_user');

        $mahasiswa = User::factory()->create();
        $mahasiswa->assignRole('mahasiswa');
        // Tidak ada baris magang

        $tim = Tim::first();
        $response = $this->actingAs($superUser)->patchJson(route('superuser.users.update', $mahasiswa), [
            'tim_id' => $tim->id,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['tim_id']);
    }

    public function test_profil_akun_mahasiswa_menampilkan_tim_secara_read_only(): void
    {
        $tim = Tim::where('nama', 'Distribusi')->first();

        // 1. Mahasiswa dengan alokasi tim
        $mhsDenganTim = User::factory()->create();
        $mhsDenganTim->assignRole('mahasiswa');
        Magang::create([
            'user_id' => $mhsDenganTim->id,
            'tim_id' => $tim->id,
            'tanggal_mulai' => Carbon::today(),
            'tanggal_selesai' => Carbon::today()->addMonths(2),
            'status' => 'active',
        ]);

        $resp1 = $this->actingAs($mhsDenganTim)->get(route('profile.edit'));
        $resp1->assertOk();
        $resp1->assertSee('Tim');
        $resp1->assertSee('Distribusi');

        // 2. Mahasiswa tanpa alokasi tim
        $mhsTanpaTim = User::factory()->create();
        $mhsTanpaTim->assignRole('mahasiswa');
        Magang::create([
            'user_id' => $mhsTanpaTim->id,
            'tim_id' => null,
            'tanggal_mulai' => Carbon::today(),
            'tanggal_selesai' => Carbon::today()->addMonths(2),
            'status' => 'active',
        ]);

        $resp2 = $this->actingAs($mhsTanpaTim)->get(route('profile.edit'));
        $resp2->assertOk();
        $resp2->assertSee('Belum dialokasikan');
    }
}
