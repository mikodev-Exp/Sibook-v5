<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusMagang;
use App\Http\Controllers\Controller;
use App\Models\Magang;
use App\Models\User;
use App\Models\Tim;
use App\Models\Jurusan;
use App\Services\ExportRekapService;
use App\Services\GsbpmSummaryService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class MahasiswaController extends Controller
{
    public function index(Request $request)
    {
        $query = User::role('mahasiswa')->with(['mahasiswaProfile.rumpunJurusan', 'magang.tim']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('mahasiswaProfile', function ($pq) use ($search) {
                      $pq->where('universitas', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%")
                        ->orWhere('program_studi', 'like', "%{$search}%");
                  });
            });
        }

        $mahasiswas = $query->latest()->paginate(15)->withQueryString();

        // Data untuk Form Alokasi Tim
        $today = Carbon::today()->toDateString();
        $daftarTim = Tim::orderBy('nama')->get();
        $daftarJurusan = Jurusan::orderBy('nama')->get();
        $totalPesertaAktif = Magang::where('status', 'active')->whereDate('tanggal_selesai', '>=', $today)->count();
        $unassignedCount = Magang::whereNull('tim_id')->where('status', 'active')->whereDate('tanggal_selesai', '>=', $today)->count();

        $gsbpmMap = GsbpmSummaryService::mapByUserIds($mahasiswas->pluck('id'));

        return view('admin.mahasiswa.index', compact(
            'mahasiswas', 
            'daftarTim', 
            'daftarJurusan', 
            'totalPesertaAktif', 
            'unassignedCount',
            'gsbpmMap'
        ));
    }

    // --- Method untuk Modal Alokasi ---
    public function show(int $id)
    {
        $user = User::role('mahasiswa')
            ->select(['id', 'name', 'email'])
            ->with(['mahasiswaProfile.rumpunJurusan', 'magang.tim'])
            ->findOrFail($id);

        $profile = $user->mahasiswaProfile;
        $magang = $user->magang;

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'profile' => $profile ? [
                'universitas' => $profile->universitas ?? '-',
                'program_studi' => $profile->program_studi ?? '-',
                'jurusan_id' => $profile->jurusan_id,
                'rumpun_jurusan' => $profile->rumpunJurusan?->nama ?? ($profile->jurusan ?: '-'),
            ] : null,
            'magang' => $magang ? [
                'id' => $magang->id,
                'tim_id' => $magang->tim_id,
                'tim_nama' => $magang->tim?->nama ?? 'Belum dialokasikan',
                'status' => $magang->status->value ?? $magang->status,
                'periode' => ($magang->tanggal_mulai ? $magang->tanggal_mulai->translatedFormat('d M Y') : '-') . ' s/d ' . ($magang->tanggal_selesai ? $magang->tanggal_selesai->translatedFormat('d M Y') : '-'),
            ] : null,
            'gsbpm' => GsbpmSummaryService::forUser($user),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'tim_id' => ['nullable', 'exists:tims,id'],
            'jurusan_id' => ['nullable', 'exists:jurusans,id'],
        ]);

        $user = User::role('mahasiswa')->with(['magang', 'mahasiswaProfile'])->findOrFail($id);

        if (!empty($validated['tim_id']) && !$user->magang) {
            return response()->json([
                'message' => 'Peserta belum memiliki periode magang.',
                'errors' => ['tim_id' => ['Peserta belum memiliki data periode magang terdaftar.']],
            ], 422);
        }

        if ($user->magang) {
            $user->magang->update(['tim_id' => $validated['tim_id'] ?? null]);
        }

        if ($user->mahasiswaProfile && array_key_exists('jurusan_id', $validated)) {
            $user->mahasiswaProfile->update(['jurusan_id' => $validated['jurusan_id']]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Alokasi tim berhasil disimpan.',
        ]);
    }

    // --- Method Bawaan Teman Anda ---
    public function laporan(User $user, Request $request)
    {
        $user->load(['mahasiswaProfile', 'magang']);

        $bulan = $request->input('bulan');

        $presensiQuery = $user->presensis()->orderBy('tanggal', 'desc');
        if ($bulan) { $presensiQuery->where('tanggal', 'like', "{$bulan}%"); }
        $presensis = $presensiQuery->get();

        $logbookQuery = $user->logbooks()->orderBy('tanggal', 'desc');
        if ($bulan) { $logbookQuery->where('tanggal', 'like', "{$bulan}%"); }
        $logbooks = $logbookQuery->get();

        $perizinanQuery = $user->perizinans()->orderBy('tanggal_mulai', 'desc');
        if ($bulan) { $perizinanQuery->where('tanggal_mulai', 'like', "{$bulan}%"); }
        $perizinans = $perizinanQuery->get();

        $totalHadir = $user->presensis()->where('status', 'hadir')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $totalTerlambat = $user->presensis()->where('status', 'terlambat')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $totalIzin = $user->presensis()->where('status', 'izin')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count() 
                   + $user->perizinans()->where('status', 'approved')->when($bulan, fn($q) => $q->where('tanggal_mulai', 'like', "{$bulan}%"))->count();
        $totalSakit = $user->presensis()->where('status', 'sakit')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $totalAlpha = $user->presensis()->where('status', 'alpha')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $totalPresensi = $user->presensis()->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $rateKehadiran = $totalPresensi > 0 ? round((($totalHadir + $totalTerlambat) / $totalPresensi) * 100, 1) : 0;

        $totalLogbook = $user->logbooks()->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $logbookApproved = $user->logbooks()->where('status', 'approved')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $logbookSubmitted = $user->logbooks()->where('status', 'submitted')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $logbookDraft = $user->logbooks()->where('status', 'draft')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();

        $totalMenitTerlambat = $user->totalMenitTerlambat();
        $menitTerlambatBulan = $bulan ? $user->totalMenitTerlambat($bulan) : $totalMenitTerlambat;

        $stats = [
            'hadir' => $totalHadir, 'terlambat' => $totalTerlambat, 'izin' => $totalIzin,
            'sakit' => $totalSakit, 'alpha' => $totalAlpha, 'total_presensi' => $totalPresensi,
            'persentase_kehadiran' => $rateKehadiran, 'total_logbook' => $totalLogbook,
            'logbook_approved' => $logbookApproved, 'logbook_submitted' => $logbookSubmitted,
            'logbook_draft' => $logbookDraft, 'total_menit_terlambat' => $totalMenitTerlambat,
            'menit_terlambat_bulan' => $menitTerlambatBulan, 'formatted_total_terlambat' => $user->formattedTotalTerlambat(),
        ];

        return view('admin.mahasiswa.laporan', compact('user', 'presensis', 'logbooks', 'perizinans', 'stats', 'bulan'));
    }

    public function exportLaporan(User $user, Request $request, ExportRekapService $exportService)
    {
        $termasukLembur = $request->boolean('termasuk_lembur', true);
        return $exportService->exportRekapKehadiranCustom($user, $termasukLembur, $request->input('bulan'));
    }

    public function exportAll(Request $request, ExportRekapService $exportService)
    {
        $query = User::role('mahasiswa')->with(['mahasiswaProfile', 'magang']);
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('mahasiswaProfile', function ($pq) use ($search) {
                      $pq->where('universitas', 'like', "%{$search}%")->orWhere('nim', 'like', "%{$search}%")->orWhere('program_studi', 'like', "%{$search}%");
                  });
            });
        }
        $mahasiswas = $query->latest()->get();
        return $exportService->exportSemuaMahasiswa($mahasiswas);
    }

    public function updatePeriode(Request $request, User $user)
    {
        $request->validate([
            'tanggal_mulai'   => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status'          => ['nullable', 'string', 'in:active,completed,terminated'],
            'no_surat'        => ['nullable', 'string', 'max:255'],
        ]);

        if (!$user->hasRole('mahasiswa')) { $user->syncRoles(['mahasiswa']); }

        $mulai = \Carbon\Carbon::parse($request->tanggal_mulai);
        $selesai = \Carbon\Carbon::parse($request->tanggal_selesai);
        $status = $request->status ?? StatusMagang::Active->value;
        
        if ($status === 'active' && today()->gt($selesai)) { $status = StatusMagang::Completed->value; }

        Magang::updateOrCreate(
            ['user_id' => $user->id],
            ['tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai, 'status' => $status, 'no_surat' => $request->no_surat]
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Periode magang mahasiswa berhasil diperbarui.']);
        }
        return back()->with('success', 'Periode magang mahasiswa berhasil diperbarui.');
    }
}