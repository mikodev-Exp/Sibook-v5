<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusMagang;
use App\Http\Controllers\Controller;
use App\Models\Magang;
use App\Models\User;
use App\Services\ExportRekapService;
use Illuminate\Http\Request;

class MahasiswaController extends Controller
{
    public function index(Request $request)
    {
        $query = User::role('mahasiswa')->with(['mahasiswaProfile', 'magang']);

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

        return view('admin.mahasiswa.index', compact('mahasiswas'));
    }

    /**
     * Halaman laporan lengkap per mahasiswa (dibuka di tab baru sesuai diagram)
     */
    public function laporan(User $user, Request $request)
    {
        $user->load(['mahasiswaProfile', 'magang']);

        $bulan = $request->input('bulan');

        // Presensi
        $presensiQuery = $user->presensis()->orderBy('tanggal', 'desc');
        if ($bulan) {
            $presensiQuery->where('tanggal', 'like', "{$bulan}%");
        }
        $presensis = $presensiQuery->get();

        // Logbook
        $logbookQuery = $user->logbooks()->orderBy('tanggal', 'desc');
        if ($bulan) {
            $logbookQuery->where('tanggal', 'like', "{$bulan}%");
        }
        $logbooks = $logbookQuery->get();

        // Perizinan
        $perizinanQuery = $user->perizinans()->orderBy('tanggal_mulai', 'desc');
        if ($bulan) {
            $perizinanQuery->where('tanggal_mulai', 'like', "{$bulan}%");
        }
        $perizinans = $perizinanQuery->get();

        // Statistik Kehadiran (Hadir, Izin, Alpha, dsb)
        $totalHadir = $user->presensis()->where('status', 'hadir')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $totalTerlambat = $user->presensis()->where('status', 'terlambat')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $totalIzin = $user->presensis()->where('status', 'izin')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count() 
                   + $user->perizinans()->where('status', 'approved')->when($bulan, fn($q) => $q->where('tanggal_mulai', 'like', "{$bulan}%"))->count();
        $totalSakit = $user->presensis()->where('status', 'sakit')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $totalAlpha = $user->presensis()->where('status', 'alpha')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $totalPresensi = $user->presensis()->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $rateKehadiran = $totalPresensi > 0 ? round((($totalHadir + $totalTerlambat) / $totalPresensi) * 100, 1) : 0;

        // Statistik Logbook
        $totalLogbook = $user->logbooks()->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $logbookApproved = $user->logbooks()->where('status', 'approved')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $logbookSubmitted = $user->logbooks()->where('status', 'submitted')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();
        $logbookDraft = $user->logbooks()->where('status', 'draft')->when($bulan, fn($q) => $q->where('tanggal', 'like', "{$bulan}%"))->count();

        // Rekapitulasi Menit Keterlambatan (Akumulasi Tanggungan Waktu)
        $totalMenitTerlambat = $user->totalMenitTerlambat();
        $menitTerlambatBulan = $bulan ? $user->totalMenitTerlambat($bulan) : $totalMenitTerlambat;

        $stats = [
            'hadir' => $totalHadir,
            'terlambat' => $totalTerlambat,
            'izin' => $totalIzin,
            'sakit' => $totalSakit,
            'alpha' => $totalAlpha,
            'total_presensi' => $totalPresensi,
            'persentase_kehadiran' => $rateKehadiran,
            'total_logbook' => $totalLogbook,
            'logbook_approved' => $logbookApproved,
            'logbook_submitted' => $logbookSubmitted,
            'logbook_draft' => $logbookDraft,
            'total_menit_terlambat' => $totalMenitTerlambat,
            'menit_terlambat_bulan' => $menitTerlambatBulan,
            'formatted_total_terlambat' => $user->formattedTotalTerlambat(),
        ];

        return view('admin.mahasiswa.laporan', compact(
            'user', 'presensis', 'logbooks', 'perizinans', 'stats', 'bulan'
        ));
    }

    /**
     * Export file Excel rekap laporan individu mahasiswa sesuai format template resmi
     */
    public function exportLaporan(User $user, Request $request, ExportRekapService $exportService)
    {
        $termasukLembur = $request->boolean('termasuk_lembur', true);
        return $exportService->exportRekapKehadiranCustom($user, $termasukLembur, $request->input('bulan'));
    }

    /**
     * Export rekap seluruh mahasiswa magang ke file Excel
     */
    public function exportAll(Request $request, ExportRekapService $exportService)
    {
        $query = User::role('mahasiswa')->with(['mahasiswaProfile', 'magang']);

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

        $mahasiswas = $query->latest()->get();

        return $exportService->exportSemuaMahasiswa($mahasiswas);
    }

    /**
     * Update atau aktifkan kembali periode magang mahasiswa
     */
    public function updatePeriode(Request $request, User $user)
    {
        $request->validate([
            'tanggal_mulai'   => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status'          => ['nullable', 'string', 'in:active,completed,terminated'],
            'no_surat'        => ['nullable', 'string', 'max:255'],
        ]);

        // Pastikan role user adalah mahasiswa
        if (!$user->hasRole('mahasiswa')) {
            $user->syncRoles(['mahasiswa']);
        }

        $mulai = \Carbon\Carbon::parse($request->tanggal_mulai);
        $selesai = \Carbon\Carbon::parse($request->tanggal_selesai);

        // Tentukan status magang
        $status = $request->status ?? StatusMagang::Active->value;
        if ($status === 'active' && today()->gt($selesai)) {
            $status = StatusMagang::Completed->value;
        }

        Magang::updateOrCreate(
            ['user_id' => $user->id],
            [
                'tanggal_mulai'   => $mulai,
                'tanggal_selesai' => $selesai,
                'status'          => $status,
                'no_surat'        => $request->no_surat,
            ]
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Periode magang mahasiswa berhasil diperbarui.',
            ]);
        }

        return back()->with('success', 'Periode magang mahasiswa berhasil diperbarui.');
    }
}
