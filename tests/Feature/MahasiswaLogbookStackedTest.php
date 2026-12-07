<?php

namespace Tests\Feature;

use App\Models\Logbook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MahasiswaLogbookStackedTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'mahasiswa', 'guard_name' => 'web']);
        $this->mahasiswa = User::factory()->create(['name' => 'Ani Statistik']);
        $this->mahasiswa->assignRole('mahasiswa');
    }

    public function test_mahasiswa_can_stack_multiple_logbooks_on_same_day_without_reusing_hours(): void
    {
        $tanggal = now()->format('Y-m-d');

        // Kegiatan pertama: 08:00 - 11:00
        $first = $this->actingAs($this->mahasiswa)->post(route('mahasiswa.logbook.store'), [
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Collect',
            'tanggal' => $tanggal,
            'jam_mulai' => '08:00',
            'jam_selesai' => '11:00',
            'kegiatan' => 'Pembersihan Data Sensus',
            'deskripsi' => 'Membersihkan anomali data kecamatan.',
            'link_bukti' => 'https://example.com/bukti-1',
            'is_selesai' => 1,
        ]);

        $first->assertRedirect(route('mahasiswa.logbook.index'));
        $first->assertSessionHas('success');

        // Mengulang jam 11:00 ketika kegiatan pertama berakhir 11:00 harus ditolak (baru bisa 12:00)
        $sameEndHour = $this->actingAs($this->mahasiswa)->post(route('mahasiswa.logbook.store'), [
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Process',
            'tanggal' => $tanggal,
            'jam_mulai' => '11:00',
            'jam_selesai' => '13:00',
            'kegiatan' => 'Tabulasi Awal',
            'deskripsi' => 'Mencoba langsung mulai di pukul 11:00.',
            'link_bukti' => 'https://example.com/bukti-bentrok',
            'is_selesai' => 1,
        ]);

        $sameEndHour->assertSessionHasErrors('jam_mulai');
        $this->assertStringContainsString('12:00', session('error'));
        $this->assertSame(1, Logbook::where('user_id', $this->mahasiswa->id)->count());

        // Jam 11:30 masih berada di jam 11 yang sudah terisi, harus ditolak
        $midHour = $this->actingAs($this->mahasiswa)->post(route('mahasiswa.logbook.store'), [
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Process',
            'tanggal' => $tanggal,
            'jam_mulai' => '11:30',
            'jam_selesai' => '13:00',
            'kegiatan' => 'Tabulasi Setengah Jam',
            'deskripsi' => 'Mencoba mulai 11:30.',
            'link_bukti' => 'https://example.com/bukti-bentrok-2',
            'is_selesai' => 1,
        ]);

        $midHour->assertSessionHasErrors('jam_mulai');

        // Kegiatan kedua dimulai pukul 12:00 -> harus berhasil ditumpuk pada tanggal yang sama
        $second = $this->actingAs($this->mahasiswa)->post(route('mahasiswa.logbook.store'), [
            'tim' => 'Neraca',
            'jenis_gsbpm' => 'Analyse',
            'tanggal' => $tanggal,
            'jam_mulai' => '12:00',
            'jam_selesai' => '15:00',
            'kegiatan' => 'Analisis PDRB Triwulanan',
            'deskripsi' => 'Menghitung konsistensi tabel PDRB.',
            'link_bukti' => 'https://example.com/bukti-2',
            'is_selesai' => 1,
        ]);

        $second->assertRedirect(route('mahasiswa.logbook.index'));
        $second->assertSessionHas('success');
        $this->assertSame(2, Logbook::where('user_id', $this->mahasiswa->id)->whereDate('tanggal', $tanggal)->count());
    }

    public function test_overlapping_earlier_and_inner_ranges_are_rejected_while_free_earlier_slot_is_allowed(): void
    {
        $tanggal = '2026-12-07';

        Logbook::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => $tanggal,
            'tim' => 'PSS',
            'jenis_gsbpm' => 'Design',
            'jam_mulai' => '08:00',
            'jam_selesai' => '11:00',
            'kegiatan' => 'Desain Kuesioner',
            'deskripsi' => 'Menyusun pertanyaan survei.',
            'link_bukti' => 'https://example.com/design',
            'status' => 'submitted',
        ]);

        // Mengakhiri pukul 08:00 menyentuh jam 08 yang sudah dipakai
        $touchStartHour = $this->actingAs($this->mahasiswa)->post(route('mahasiswa.logbook.store'), [
            'tim' => 'PSS',
            'jenis_gsbpm' => 'Build',
            'tanggal' => $tanggal,
            'jam_mulai' => '06:00',
            'jam_selesai' => '08:00',
            'kegiatan' => 'Persiapan Pagi',
            'deskripsi' => 'Menyentuh jam 08.',
            'link_bukti' => 'https://example.com/morning-overlap',
            'is_selesai' => 1,
        ]);
        $touchStartHour->assertSessionHasErrors('jam_mulai');

        // 06:00 - 07:00 tidak menyentuh jam 08 -> diperbolehkan
        $freeEarlier = $this->actingAs($this->mahasiswa)->post(route('mahasiswa.logbook.store'), [
            'tim' => 'PSS',
            'jenis_gsbpm' => 'Specify Needs',
            'tanggal' => $tanggal,
            'jam_mulai' => '06:00',
            'jam_selesai' => '07:00',
            'kegiatan' => 'Briefing Awal Pagi',
            'deskripsi' => 'Koordinasi persiapan.',
            'link_bukti' => 'https://example.com/morning-ok',
            'is_selesai' => 1,
        ]);
        $freeEarlier->assertRedirect(route('mahasiswa.logbook.index'));
        $freeEarlier->assertSessionHas('success');
    }

    public function test_update_prevents_overlap_with_other_entries_but_allows_editing_own_slot(): void
    {
        $tanggal = '2026-12-08';

        $entry1 = Logbook::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => $tanggal,
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Collect',
            'jam_mulai' => '08:00',
            'jam_selesai' => '11:00',
            'kegiatan' => 'Kegiatan Satu',
            'deskripsi' => 'Deskripsi satu.',
            'link_bukti' => 'https://example.com/1',
            'status' => 'submitted',
        ]);

        Logbook::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => $tanggal,
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Process',
            'jam_mulai' => '12:00',
            'jam_selesai' => '15:00',
            'kegiatan' => 'Kegiatan Dua',
            'deskripsi' => 'Deskripsi dua.',
            'link_bukti' => 'https://example.com/2',
            'status' => 'submitted',
        ]);

        // Mengubah entry1 menjadi 08:00 - 11:30 tetap tidak menabrak 12:00 -> diizinkan
        $okUpdate = $this->actingAs($this->mahasiswa)->put(route('mahasiswa.logbook.update', $entry1->id), [
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Collect',
            'tanggal' => $tanggal,
            'jam_mulai' => '08:00',
            'jam_selesai' => '11:30',
            'kegiatan' => 'Kegiatan Satu Revisi',
            'deskripsi' => 'Deskripsi satu revisi.',
            'link_bukti' => 'https://example.com/1-rev',
            'is_selesai' => 1,
        ]);
        $okUpdate->assertRedirect(route('mahasiswa.logbook.index'));
        $okUpdate->assertSessionHas('success');

        // Mengubah entry1 hingga 12:00 menabrak entry2 -> harus ditolak
        $badUpdate = $this->actingAs($this->mahasiswa)->put(route('mahasiswa.logbook.update', $entry1->id), [
            'tim' => 'IPDS',
            'jenis_gsbpm' => 'Collect',
            'tanggal' => $tanggal,
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'kegiatan' => 'Kegiatan Satu Tabrak',
            'deskripsi' => 'Menabrak jam 12.',
            'link_bukti' => 'https://example.com/1-bad',
            'is_selesai' => 1,
        ]);
        $badUpdate->assertSessionHasErrors('jam_mulai');
    }

    public function test_jam_selesai_must_be_greater_than_jam_mulai_and_pages_suggest_next_start_hour(): void
    {
        $tanggal = now()->format('Y-m-d');

        Logbook::create([
            'user_id' => $this->mahasiswa->id,
            'tanggal' => $tanggal,
            'tim' => 'Distribusi',
            'jenis_gsbpm' => 'Collect',
            'jam_mulai' => '08:00',
            'jam_selesai' => '11:00',
            'kegiatan' => 'Survei Harga Konsumen',
            'deskripsi' => 'Input data pasar.',
            'link_bukti' => 'https://example.com/pasar',
            'status' => 'submitted',
        ]);

        // Halaman create & index tetap dapat diakses hari ini meski sudah ada logbook, dan menyarankan pukul 12:00
        $createRes = $this->actingAs($this->mahasiswa)->get(route('mahasiswa.logbook.create'));
        $createRes->assertStatus(200);
        $createRes->assertSee('value="12:00"', false);

        $indexRes = $this->actingAs($this->mahasiswa)->get(route('mahasiswa.logbook.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertViewHas('defaultJamMulai', '12:00');

        // jam_selesai <= jam_mulai ditolak
        $invalidOrder = $this->actingAs($this->mahasiswa)->post(route('mahasiswa.logbook.store'), [
            'tim' => 'Distribusi',
            'jenis_gsbpm' => 'Process',
            'tanggal' => $tanggal,
            'jam_mulai' => '14:00',
            'jam_selesai' => '13:00',
            'kegiatan' => 'Validasi',
            'deskripsi' => 'Jam terbalik.',
            'link_bukti' => 'https://example.com/bad-order',
            'is_selesai' => 1,
        ]);
        $invalidOrder->assertSessionHasErrors('jam_selesai');
    }

    public function test_presensi_harian_view_has_no_shadow_classes(): void
    {
        $blade = file_get_contents(resource_path('views/mahasiswa/presensi/index.blade.php'));

        $this->assertIsString($blade);
        $this->assertDoesNotMatchRegularExpression('/\bshadow(?:-[a-z0-9\[\]_,().%\/]+)?\b/', $blade);
    }
}
