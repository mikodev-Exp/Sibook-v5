<?php

namespace Tests\Feature;

use App\Models\Logbook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GsbpmDashboardAndFilterTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;
    protected User $admin;
    protected User $superUser;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'mahasiswa', 'guard_name' => 'web']);
        Role::create(['name' => 'pendaftar', 'guard_name' => 'web']);
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'super_user', 'guard_name' => 'web']);

        $this->mahasiswa = User::factory()->create(['name' => 'Budi Statistik']);
        $this->mahasiswa->assignRole('mahasiswa');

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->superUser = User::factory()->create();
        $this->superUser->assignRole('super_user');
    }

    public function test_dashboards_count_distinct_and_repeated_gsbpm_correctly(): void
    {
        Logbook::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => '2026-12-01',
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Collect',
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'kegiatan' => 'Pengumpulan Data Survei Hari 1',
            'deskripsi' => 'Survei lapangan hari pertama',
            'link_bukti' => 'https://example.com/1',
            'status' => 'submitted',
        ]);

        Logbook::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => '2026-12-02',
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Collect',
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'kegiatan' => 'Pengumpulan Data Survei Hari 2',
            'deskripsi' => 'Survei lapangan hari kedua',
            'link_bukti' => 'https://example.com/2',
            'status' => 'submitted',
        ]);

        Logbook::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => '2026-12-03',
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Design',
            'jam_mulai' => '08:00',
            'jam_selesai' => '16:00',
            'kegiatan' => 'Desain Kuesioner',
            'deskripsi' => 'Merancang instrumen kuesioner',
            'link_bukti' => 'https://example.com/3',
            'status' => 'submitted',
        ]);

        // Mahasiswa Dashboard
        $mhsResp = $this->actingAs($this->mahasiswa)->get(route('mahasiswa.dashboard'));
        $mhsResp->assertStatus(200);
        $mhsResp->assertSee('2 / 9 Macam GSBPM');
        $mhsResp->assertViewHas('gsbpmRekap', function (array $rekap) {
            return $rekap['total_macam'] === 2
                && $rekap['counts']['Collect'] === 2
                && $rekap['counts']['Design'] === 1
                && $rekap['counts']['Process'] === 0;
        });

        // Admin Dashboard
        $adminResp = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $adminResp->assertStatus(200);
        $adminResp->assertSee('Rekap Capaian Fase GSBPM Mahasiswa');
        $adminResp->assertSee('Budi Statistik');
        $adminResp->assertSee('2 / 9 Fase');

        // Super User Dashboard
        $suResp = $this->actingAs($this->superUser)->get(route('superuser.dashboard'));
        $suResp->assertStatus(200);
        $suResp->assertSee('Rekap Capaian Fase GSBPM Mahasiswa');
        $suResp->assertSee('Budi Statistik');
        $suResp->assertSee('2 / 9 Fase');
    }

    public function test_mahasiswa_logbook_can_filter_by_gsbpm_dropdown(): void
    {
        Logbook::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => '2026-12-01',
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Collect',
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'kegiatan' => 'Kegiatan Collect Saja',
            'deskripsi' => 'Deskripsi collect',
            'link_bukti' => 'https://example.com/c',
            'status' => 'submitted',
        ]);

        Logbook::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => '2026-12-02',
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Evaluate',
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'kegiatan' => 'Kegiatan Evaluate Saja',
            'deskripsi' => 'Deskripsi evaluate',
            'link_bukti' => 'https://example.com/e',
            'status' => 'submitted',
        ]);

        $filtered = $this->actingAs($this->mahasiswa)
            ->get(route('mahasiswa.logbook.index', ['gsbpm' => 'Collect']));

        $filtered->assertStatus(200);
        $filtered->assertSee('Kegiatan Collect Saja');
        $filtered->assertDontSee('Kegiatan Evaluate Saja');
    }
}
