<?php

namespace Tests\Feature;

use App\Models\PermohonanMagang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UjianLinkAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected User $superUser;
    protected User $pendaftar;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'super_user', 'guard_name' => 'web']);
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'pendaftar', 'guard_name' => 'web']);
        Role::create(['name' => 'mahasiswa', 'guard_name' => 'web']);

        $this->superUser = User::factory()->create();
        $this->superUser->assignRole('super_user');

        $this->pendaftar = User::factory()->create();
        $this->pendaftar->assignRole('pendaftar');
    }

    public function test_superuser_can_save_4_links_and_pendaftar_gets_random_link_that_updates_live(): void
    {
        $initialLinks = [
            1 => 'https://example.com/ujian-1',
            2 => 'https://example.com/ujian-2',
            3 => 'https://example.com/ujian-3',
            4 => 'https://example.com/ujian-4',
        ];

        $saveResponse = $this->actingAs($this->superUser)
            ->put(route('superuser.ujian.links.update'), [
                'links' => $initialLinks,
            ]);

        $saveResponse->assertRedirect(route('superuser.ujian.index'));

        $registerResponse = $this->post(route('pendaftar.register.store'), [
            'nama_lengkap' => 'Peserta Uji Link',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '2003-05-14',
            'no_hp' => '081234567890',
            'link_pasfoto' => 'https://drive.google.com/file/d/pasfoto',
            'username_ig' => 'peserta_uji',
            'universitas' => 'ITS',
            'program_studi' => 'Statistika',
            'nama_dosen_pembimbing' => 'Dr. Statistik',
            'no_hp_dosen_pembimbing' => '081298765432',
            'status_konversi' => '1',
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2027-03-19',
            'device' => 'Laptop Pribadi',
            'status_asuransi' => '1',
            'link_bukti_asuransi' => 'https://drive.google.com/file/d/asuransi',
            'link_berkas' => 'https://drive.google.com/file/d/berkas',
            'email' => 'peserta.link@example.com',
            'password' => 'password123',
        ]);

        $registerResponse->assertRedirect(route('pendaftar.dashboard'));

        $newUser = User::where('email', 'peserta.link@example.com')->firstOrFail();
        $permohonan = $newUser->permohonanMagang;

        $this->assertNotNull($permohonan);
        $this->assertEquals('2003-05-14', $newUser->mahasiswaProfile?->tanggal_lahir?->format('Y-m-d'));
        $this->assertNotNull($permohonan->token_ujian);
        $this->assertContains($permohonan->link_ujian_slot, [1, 2, 3, 4]);
        $this->assertEquals($initialLinks[$permohonan->link_ujian_slot], $permohonan->link_ujian);

        $assignedSlot = $permohonan->link_ujian_slot;
        $updatedLinks = [
            1 => 'https://example.com/baru-1',
            2 => 'https://example.com/baru-2',
            3 => 'https://example.com/baru-3',
            4 => 'https://example.com/baru-4',
        ];

        $this->actingAs($this->superUser)
            ->put(route('superuser.ujian.links.update'), [
                'links' => $updatedLinks,
            ])
            ->assertRedirect(route('superuser.ujian.index'));

        $permohonan->refresh();
        $this->assertEquals($updatedLinks[$assignedSlot], $permohonan->link_ujian);

        $this->actingAs($newUser)
            ->post(route('pendaftar.ujian.verify'), ['token' => $permohonan->token_ujian])
            ->assertSessionHas('success');

        $ujianPage = $this->actingAs($newUser)->get(route('pendaftar.ujian.index'));
        $ujianPage->assertStatus(200);
        $ujianPage->assertSee('Tes Kemampuan Dasar');
        $ujianPage->assertSee('Wawancara');
        $ujianPage->assertDontSee('Ujian Esai');
        $ujianPage->assertDontSee('Ujian Tulis');
        $ujianPage->assertSee($updatedLinks[$assignedSlot]);

        $formattedDob = $newUser->mahasiswaProfile->tanggal_lahir->translatedFormat('d F Y');
        $adminUser = User::factory()->create();
        $adminUser->assignRole('admin');

        $this->actingAs($adminUser)
            ->get(route('admin.permohonan.show', $permohonan))
            ->assertStatus(200)
            ->assertSee('Tanggal Lahir')
            ->assertSee($formattedDob);

        $this->actingAs($this->superUser)
            ->get(route('superuser.permohonan.show', $permohonan))
            ->assertStatus(200)
            ->assertSee('Tanggal Lahir')
            ->assertSee($formattedDob);

        $newUser->syncRoles(['mahasiswa']);
        $this->actingAs($this->superUser)
            ->getJson(route('superuser.users.show', $newUser))
            ->assertStatus(200)
            ->assertJsonPath('profile.tanggal_lahir', $formattedDob);
    }

    public function test_superuser_can_update_tkd_and_wawancara_results(): void
    {
        $permohonan = PermohonanMagang::create([
            'user_id' => $this->pendaftar->id,
            'tanggal_mulai_rencana' => '2026-12-07',
            'tanggal_selesai_rencana' => '2027-03-19',
            'status' => 'submitted',
        ]);

        $response = $this->actingAs($this->superUser)
            ->put(route('superuser.ujian.update', $permohonan), [
                'nilai_tkd' => 88,
                'status_ujian_tkd' => 'lulus',
                'nilai_interview' => 92,
                'status_interview' => 'lulus',
            ]);

        $response->assertRedirect(route('superuser.ujian.index'));

        $permohonan->refresh();
        $this->assertEquals(88, $permohonan->nilai_tulis);
        $this->assertEquals('lulus', $permohonan->status_ujian_tulis);
        $this->assertEquals(92, $permohonan->nilai_interview);
        $this->assertEquals('lulus', $permohonan->status_interview);
    }

    public function test_asuransi_kesehatan_choice_controls_link_requirement(): void
    {
        $basePayload = [
            'nama_lengkap' => 'Peserta Tanpa Asuransi',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '2004-02-20',
            'no_hp' => '081234567891',
            'link_pasfoto' => 'https://drive.google.com/file/d/pasfoto2',
            'username_ig' => 'peserta_dua',
            'universitas' => 'UNAIR',
            'program_studi' => 'Statistika',
            'nama_dosen_pembimbing' => 'Dr. Data',
            'no_hp_dosen_pembimbing' => '081298765433',
            'status_konversi' => '0',
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2027-03-19',
            'device' => 'Laptop Pribadi',
            'link_berkas' => 'https://drive.google.com/file/d/berkas2',
            'email' => 'tanpa.asuransi@example.com',
            'password' => 'password123',
        ];

        // 1. Jika memilih memiliki asuransi (1) tanpa link bukti -> wajib error
        $this->post(route('pendaftar.register.store'), array_merge($basePayload, [
            'status_asuransi' => '1',
            'link_bukti_asuransi' => '',
        ]))->assertSessionHasErrors('link_bukti_asuransi');

        // 2. Jika memilih tidak memiliki asuransi (0) tanpa link bukti -> berhasil
        $this->post(route('pendaftar.register.store'), array_merge($basePayload, [
            'status_asuransi' => '0',
        ]))->assertRedirect(route('pendaftar.dashboard'));

        $user = User::where('email', 'tanpa.asuransi@example.com')->firstOrFail();
        $this->assertFalse((bool) $user->mahasiswaProfile->punya_bpjs);
        $this->assertEquals('Tidak memiliki asuransi kesehatan', $user->mahasiswaProfile->asuransi_kegiatan);
        $this->assertNull($user->mahasiswaProfile->link_bukti_asuransi);
    }

    public function test_superuser_can_save_sps_links_and_input_nilai_via_popup_modal(): void
    {
        $links = [
            1 => 'https://forms.gle/ujian-paket-1',
            2 => 'https://forms.gle/ujian-paket-2',
            3 => 'https://forms.gle/ujian-paket-3',
            4 => 'https://forms.gle/ujian-paket-4',
        ];
        $spsLinks = [
            1 => 'https://sps.bps.go.id/paket-1',
            2 => 'https://sps.bps.go.id/paket-2',
            3 => 'https://sps.bps.go.id/paket-3',
            4 => 'https://sps.bps.go.id/paket-4',
        ];

        $this->actingAs($this->superUser)
            ->put(route('superuser.ujian.links.update'), [
                'links' => $links,
                'sps_links' => $spsLinks,
            ])
            ->assertRedirect(route('superuser.ujian.index'))
            ->assertSessionHas('success');

        $this->assertEquals($spsLinks, \App\Services\UjianLinkService::getSpsLinks());

        $permohonan = PermohonanMagang::create([
            'user_id' => $this->pendaftar->id,
            'tanggal_mulai_rencana' => '2026-12-01',
            'tanggal_selesai_rencana' => '2027-02-28',
            'status' => 'submitted',
            'token_ujian' => '123456',
            'token_verified_at' => now(),
            'link_ujian_slot' => 2,
            'link_ujian' => $links[2],
        ]);

        // Halaman Super Admin ujian merender pop-up Input Nilai & input Link SPS 1..4
        $indexRes = $this->actingAs($this->superUser)->get(route('superuser.ujian.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('openNilaiModal(' . $permohonan->id . ')', false);
        $indexRes->assertSee('Link SPS 1');
        $indexRes->assertSee('Link SPS 4');
        $indexRes->assertSee($spsLinks[2]);

        // Halaman ujian pendaftar hanya menampilkan link form ujian (bukan link SPS)
        $pendaftarUjian = $this->actingAs($this->pendaftar)->get(route('pendaftar.ujian.index'));
        $pendaftarUjian->assertStatus(200);
        $pendaftarUjian->assertSee($links[2]);
        $pendaftarUjian->assertDontSee('Buka Link SPS');
        $pendaftarUjian->assertDontSee($spsLinks[2]);

        // Simpan nilai dari form modal pop-up
        $this->actingAs($this->superUser)
            ->put(route('superuser.ujian.update', $permohonan), [
                'nilai_tkd' => 88,
                'status_ujian_tkd' => 'lulus',
                'nilai_interview' => 92,
                'status_interview' => 'lulus',
            ])
            ->assertRedirect(route('superuser.ujian.index'))
            ->assertSessionHas('success');

        $permohonan->refresh();
        $this->assertSame(88, (int) $permohonan->nilai_tulis);
        $this->assertSame(92, (int) $permohonan->nilai_interview);
        $this->assertSame('lulus', $permohonan->status_ujian_tulis);
        $this->assertSame('lulus', $permohonan->status_interview);
    }
}
