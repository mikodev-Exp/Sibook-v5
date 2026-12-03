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
        Role::create(['name' => 'pendaftar', 'guard_name' => 'web']);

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
            'asuransi_kegiatan' => 'BPJS Kesehatan',
            'link_bukti_asuransi' => 'https://drive.google.com/file/d/asuransi',
            'link_berkas' => 'https://drive.google.com/file/d/berkas',
            'email' => 'peserta.link@example.com',
            'password' => 'password123',
        ]);

        $registerResponse->assertRedirect(route('pendaftar.dashboard'));

        $newUser = User::where('email', 'peserta.link@example.com')->firstOrFail();
        $permohonan = $newUser->permohonanMagang;

        $this->assertNotNull($permohonan);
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
}
