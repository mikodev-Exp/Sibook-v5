<?php

namespace Tests\Feature;

use App\Enums\StatusMagang;
use App\Enums\StatusPermohonan;
use App\Models\Jurusan;
use App\Models\Logbook;
use App\Models\Magang;
use App\Models\MahasiswaProfile;
use App\Models\PermohonanDokumen;
use App\Models\PermohonanMagang;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuperAdminEditMahasiswaAndAdminGsbpmTest extends TestCase
{
    use RefreshDatabase;

    protected User $superUser;
    protected User $admin;
    protected User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'super_user', 'guard_name' => 'web']);
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'mahasiswa', 'guard_name' => 'web']);
        Role::create(['name' => 'pendaftar', 'guard_name' => 'web']);

        $this->superUser = User::factory()->create(['name' => 'Kepala BPS']);
        $this->superUser->assignRole('super_user');

        $this->admin = User::factory()->create(['name' => 'Admin Kepegawaian']);
        $this->admin->assignRole('admin');

        $this->mahasiswa = User::factory()->create([
            'name' => 'Rina Salah Input',
            'email' => 'rina.lama@example.com',
        ]);
        $this->mahasiswa->assignRole('mahasiswa');
    }

    public function test_super_admin_can_view_and_edit_pendaftaran_profil_and_masa_magang(): void
    {
        $jurusanLama = Jurusan::create(['nama' => 'Teknik Informatika']);
        $jurusanBaru = Jurusan::create(['nama' => 'Statistika & Sains Data']);
        $timLama = Tim::create(['nama' => 'Distribusi', 'aktif' => true]);
        $timBaru = Tim::create(['nama' => 'IPDS', 'aktif' => true]);

        MahasiswaProfile::create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '111000',
            'universitas' => 'Kampus Salah Ketik',
            'program_studi' => 'Prodi Lama',
            'jurusan_id' => $jurusanLama->id,
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '2003-01-15',
            'no_hp' => '0811111111',
            'punya_bpjs' => false,
            'asuransi_kegiatan' => 'Tidak memiliki asuransi kesehatan',
        ]);

        $permohonan = PermohonanMagang::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal_mulai_rencana' => '2026-10-01',
            'tanggal_selesai_rencana' => '2026-11-30',
            'status' => StatusPermohonan::Approved,
        ]);

        PermohonanDokumen::create([
            'permohonan_id' => $permohonan->id,
            'jenis' => 'berkas_gabungan',
            'nama_asli' => 'Berkas Awal',
            'path' => 'https://drive.google.com/file/lama',
        ]);

        Magang::create([
            'user_id' => $this->mahasiswa->id,
            'tim_id' => $timLama->id,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-11-30',
            'status' => StatusMagang::Completed,
            'no_surat' => 'B-001/LAMA/2026',
        ]);

        // 1. Endpoint show mengembalikan profil, permohonan, dan masa magang (ISO dates)
        $showRes = $this->actingAs($this->superUser)
            ->getJson(route('superuser.users.show', $this->mahasiswa->id));

        $showRes->assertOk()
            ->assertJsonPath('profile.nim', '111000')
            ->assertJsonPath('profile.tanggal_lahir_iso', '2003-01-15')
            ->assertJsonPath('permohonan.tanggal_mulai_rencana', '2026-10-01')
            ->assertJsonPath('permohonan.link_berkas', 'https://drive.google.com/file/lama')
            ->assertJsonPath('magang.tanggal_mulai_iso', '2026-10-01')
            ->assertJsonPath('magang.tanggal_selesai_iso', '2026-11-30');

        // 2. Super Admin memperbaiki pendaftaran, profil, dan mengubah tanggal masa magang
        $updateRes = $this->actingAs($this->superUser)
            ->patchJson(route('superuser.users.update', $this->mahasiswa->id), [
                'name' => 'Rina Perbaikan Nama',
                'email' => 'rina.baru@example.com',
                'universitas' => 'Institut Teknologi Sepuluh Nopember',
                'program_studi' => 'S1 Statistika',
                'jurusan_id' => $jurusanBaru->id,
                'jenis_kelamin' => 'Perempuan',
                'tanggal_lahir' => '2003-05-20',
                'no_hp' => '0899999999',
                'nama_dosen_pembimbing' => 'Dr. Andi Wijaya',
                'no_hp_dosen_pembimbing' => '08123456789',
                'username_ig' => '@rina.stat',
                'status_konversi' => '1',
                'device' => 'Laptop Windows',
                'memiliki_asuransi' => 'ya',
                'link_bukti_asuransi' => 'https://drive.google.com/asuransi-baru',

                'tanggal_mulai_rencana' => '2026-12-01',
                'tanggal_selesai_rencana' => '2027-02-28',
                'permohonan_status' => 'approved',
                'link_berkas' => 'https://drive.google.com/berkas-revisi',
                'catatan_superuser' => 'Diperbaiki oleh Super Admin',

                'tim_id' => $timBaru->id,
                'magang_tanggal_mulai' => '2026-12-01',
                'magang_tanggal_selesai' => '2027-02-28',
                'magang_status' => 'active',
                'no_surat' => 'B-999/REVISI/2026',
            ]);

        $updateRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('row.name', 'Rina Perbaikan Nama')
            ->assertJsonPath('row.tim_nama', 'IPDS')
            ->assertJsonPath('row.jurusan_nama', 'Statistika & Sains Data');

        $this->mahasiswa->refresh();
        $profile = $this->mahasiswa->mahasiswaProfile;
        $permohonan->refresh();
        $magang = $this->mahasiswa->magang;

        $this->assertSame('Rina Perbaikan Nama', $this->mahasiswa->name);
        $this->assertSame('rina.baru@example.com', $this->mahasiswa->email);
        $this->assertSame('Institut Teknologi Sepuluh Nopember', $profile->universitas);
        $this->assertSame('2003-05-20', $profile->tanggal_lahir->format('Y-m-d'));
        $this->assertSame('rina.stat', $profile->username_ig);
        $this->assertTrue((bool) $profile->status_konversi);
        $this->assertTrue((bool) $profile->punya_bpjs);
        $this->assertSame('https://drive.google.com/asuransi-baru', $profile->link_bukti_asuransi);

        $this->assertSame('2026-12-01', $permohonan->tanggal_mulai_rencana->format('Y-m-d'));
        $this->assertSame('2027-02-28', $permohonan->tanggal_selesai_rencana->format('Y-m-d'));
        $this->assertSame('https://drive.google.com/berkas-revisi', $permohonan->dokumens()->first()->path);

        $this->assertSame($timBaru->id, $magang->tim_id);
        $this->assertSame('2026-12-01', $magang->tanggal_mulai->format('Y-m-d'));
        $this->assertSame('2027-02-28', $magang->tanggal_selesai->format('Y-m-d'));
        $this->assertSame(StatusMagang::Active, $magang->status);
        $this->assertSame('B-999/REVISI/2026', $magang->no_surat);
    }

    public function test_super_admin_validation_rejects_invalid_magang_end_date_and_missing_insurance_proof(): void
    {
        MahasiswaProfile::create([
            'user_id' => $this->mahasiswa->id,
            'universitas' => 'UNAIR',
        ]);

        Magang::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => StatusMagang::Active,
        ]);

        $badDates = $this->actingAs($this->superUser)
            ->patchJson(route('superuser.users.update', $this->mahasiswa->id), [
                'name' => $this->mahasiswa->name,
                'email' => $this->mahasiswa->email,
                'magang_tanggal_mulai' => '2026-12-15',
                'magang_tanggal_selesai' => '2026-12-01',
            ]);
        $badDates->assertStatus(422)->assertJsonValidationErrors(['magang_tanggal_selesai']);

        $badInsurance = $this->actingAs($this->superUser)
            ->patchJson(route('superuser.users.update', $this->mahasiswa->id), [
                'name' => $this->mahasiswa->name,
                'email' => $this->mahasiswa->email,
                'memiliki_asuransi' => 'ya',
                'link_bukti_asuransi' => '',
            ]);
        $badInsurance->assertStatus(422)->assertJsonValidationErrors(['link_bukti_asuransi']);
    }

    public function test_admin_mahasiswa_index_and_detail_include_gsbpm_completion_for_popup(): void
    {
        Logbook::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => '2026-12-01',
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Collect',
            'jam_mulai' => '08:00',
            'jam_selesai' => '11:00',
            'kegiatan' => 'Pengumpulan Data 1',
            'deskripsi' => 'Survei lapangan',
            'link_bukti' => 'https://example.com/1',
            'status' => 'submitted',
        ]);

        Logbook::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => '2026-12-01',
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Collect',
            'jam_mulai' => '12:00',
            'jam_selesai' => '15:00',
            'kegiatan' => 'Pengumpulan Data 2',
            'deskripsi' => 'Entri lanjutan',
            'link_bukti' => 'https://example.com/2',
            'status' => 'submitted',
        ]);

        Logbook::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => '2026-12-02',
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Analyse',
            'jam_mulai' => '08:00',
            'jam_selesai' => '11:00',
            'kegiatan' => 'Analisis Data',
            'deskripsi' => 'Tabulasi deskriptif',
            'link_bukti' => 'https://example.com/3',
            'status' => 'submitted',
        ]);

        $indexRes = $this->actingAs($this->admin)->get(route('admin.mahasiswa.index'));

        $indexRes->assertStatus(200);
        $indexRes->assertSee('GSBPM: 2 / 9 fase');
        $indexRes->assertSee('openGsbpmModal(' . $this->mahasiswa->id . ')', false);
        $indexRes->assertViewHas('gsbpmMap', function (array $map) {
            $data = $map[$this->mahasiswa->id] ?? null;

            return $data !== null
                && $data['total_macam'] === 2
                && $data['total_opsi'] === 9
                && $data['total_entri'] === 3
                && $data['counts']['Collect'] === 2
                && $data['counts']['Analyse'] === 1
                && $data['counts']['Design'] === 0;
        });

        $detailRes = $this->actingAs($this->admin)
            ->getJson(route('admin.mahasiswa.show', $this->mahasiswa->id));

        $detailRes->assertOk()
            ->assertJsonPath('gsbpm.total_macam', 2)
            ->assertJsonPath('gsbpm.total_opsi', 9)
            ->assertJsonPath('gsbpm.total_entri', 3)
            ->assertJsonPath('gsbpm.counts.Collect', 2)
            ->assertJsonPath('gsbpm.counts.Analyse', 1);
    }
}
