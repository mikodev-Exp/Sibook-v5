<?php

namespace App\Http\Controllers\SuperUser;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Magang;
use App\Models\Tim;
use App\Models\User;
use App\Services\KuotaMagang;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Tampilkan halaman daftar user mahasiswa dan alokasi tim.
     */
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasRole('super_user'), 403, 'Akses ditolak.');

        $today = Carbon::today()->toDateString();

        // 1. Data Ringkasan
        // (a) Total peserta magang aktif
        $totalPesertaAktif = KuotaMagang::totalPesertaAktif();

        // (b) Jumlah peserta per tim + Belum dialokasikan (dari peserta magang aktif)
        $daftarTim = Tim::where('aktif', true)->orderBy('nama')->get();

        $timCounts = $daftarTim->map(function ($tim) use ($today) {
            $count = Magang::query()
                ->where('tim_id', $tim->id)
                ->where('status', 'active')
                ->whereDate('tanggal_selesai', '>=', $today)
                ->count();

            return [
                'id' => $tim->id,
                'nama' => $tim->nama,
                'count' => $count,
            ];
        });

        $unassignedCount = Magang::query()
            ->whereNull('tim_id')
            ->where('status', 'active')
            ->whereDate('tanggal_selesai', '>=', $today)
            ->count();

        // (c) Terpakai / sisa kuota per kelompok kuota
        $kuotaRingkasan = KuotaMagang::ringkasan();

        // 2. Query Tabel Peserta Magang (Role Mahasiswa)
        $query = User::role('mahasiswa')
            ->with([
                'mahasiswaProfile.rumpunJurusan',
                'magang.tim',
            ]);

        // Filter Pencarian (nama, email, NIM, universitas)
        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('mahasiswaProfile', function ($pq) use ($search) {
                      $pq->where('nim', 'like', "%{$search}%")
                         ->orWhere('universitas', 'like', "%{$search}%");
                  });
            });
        }

        // Filter Tim (termasuk unassigned)
        if ($timId = $request->input('tim_id')) {
            if ($timId === 'unassigned') {
                $query->where(function ($q) {
                    $q->whereDoesntHave('magang')
                      ->orWhereHas('magang', function ($mq) {
                          $mq->whereNull('tim_id');
                      });
                });
            } else {
                $query->whereHas('magang', function ($mq) use ($timId) {
                    $mq->where('tim_id', $timId);
                });
            }
        }

        // Filter Status Magang
        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->whereHas('magang', function ($mq) use ($today) {
                    $mq->where('status', 'active')
                       ->whereDate('tanggal_selesai', '>=', $today);
                });
            } elseif ($status === 'completed') {
                $query->whereHas('magang', function ($mq) use ($today) {
                    $mq->where('status', 'completed')
                       ->orWhereDate('tanggal_selesai', '<', $today);
                });
            } elseif ($status === 'no_magang') {
                $query->whereDoesntHave('magang');
            } else {
                $query->whereHas('magang', function ($mq) use ($status) {
                    $mq->where('status', $status);
                });
            }
        }

        $users = $query->orderBy('name', 'asc')->paginate(15)->withQueryString();
        $daftarJurusan = Jurusan::orderBy('nama')->get();

        return view('superuser.users.index', compact(
            'users',
            'daftarTim',
            'daftarJurusan',
            'totalPesertaAktif',
            'timCounts',
            'unassignedCount',
            'kuotaRingkasan'
        ));
    }

    /**
     * Ambil data profil mahasiswa secara cepat (JSON) untuk modal popup.
     */
    public function show(int $id): JsonResponse
    {
        abort_unless(auth()->user()->hasRole('super_user'), 403, 'Akses ditolak.');

        $user = User::role('mahasiswa')
            ->select(['id', 'name', 'email'])
            ->with([
                'mahasiswaProfile' => function ($q) {
                    $q->select([
                        'id', 'user_id', 'nim', 'universitas', 'program_studi',
                        'jurusan', 'jurusan_id', 'angkatan', 'jenis_kelamin',
                        'no_hp', 'nama_dosen_pembimbing', 'no_hp_dosen_pembimbing',
                        'username_ig', 'punya_bpjs', 'asuransi_kegiatan', 'link_pasfoto'
                    ]);
                },
                'mahasiswaProfile.rumpunJurusan',
                'magang.tim',
            ])
            ->findOrFail($id);

        $profile = $user->mahasiswaProfile;
        $magang = $user->magang;

        $statusMagang = 'Belum Ada';
        $statusColor = 'gray';
        $rawStatus = $magang?->status instanceof \App\Enums\StatusMagang 
            ? $magang->status->value 
            : (string)($magang?->status ?? '');

        if ($magang) {
            $isCompleted = ($rawStatus === 'completed' || ($magang->tanggal_selesai && now()->gt($magang->tanggal_selesai)));
            if ($isCompleted) {
                $statusMagang = 'Periode Selesai';
                $statusColor = 'zinc';
            } elseif ($rawStatus === 'active') {
                $statusMagang = 'Aktif';
                $statusColor = 'emerald';
            } else {
                $statusMagang = $magang->status instanceof \App\Enums\StatusMagang 
                    ? $magang->status->label() 
                    : ucfirst($rawStatus);
                $statusColor = 'amber';
            }
        }

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'profile' => $profile ? [
                'nim' => $profile->nim ?? '-',
                'universitas' => $profile->universitas ?? '-',
                'program_studi' => $profile->program_studi ?? '-',
                'jurusan_id' => $profile->jurusan_id,
                'rumpun_jurusan' => $profile->rumpunJurusan?->nama ?? ($profile->jurusan ?: '-'),
                'angkatan' => $profile->angkatan ?? '-',
                'jenis_kelamin' => $profile->jenis_kelamin ?? '-',
                'no_hp' => $profile->no_hp ?? '-',
                'nama_dosen_pembimbing' => $profile->nama_dosen_pembimbing ?? '-',
                'no_hp_dosen_pembimbing' => $profile->no_hp_dosen_pembimbing ?? '-',
                'username_ig' => $profile->username_ig ?? '-',
                'punya_bpjs' => (bool)$profile->punya_bpjs,
                'asuransi_kegiatan' => (bool)$profile->asuransi_kegiatan,
                'link_pasfoto' => $profile->link_pasfoto,
            ] : null,
            'magang' => $magang ? [
                'id' => $magang->id,
                'tim_id' => $magang->tim_id,
                'tim_nama' => $magang->tim?->nama ?? 'Belum dialokasikan',
                'status' => $rawStatus,
                'status_label' => $statusMagang,
                'status_color' => $statusColor,
                'tanggal_mulai' => $magang->tanggal_mulai ? $magang->tanggal_mulai->translatedFormat('d M Y') : '-',
                'tanggal_selesai' => $magang->tanggal_selesai ? $magang->tanggal_selesai->translatedFormat('d M Y') : '-',
                'periode' => ($magang->tanggal_mulai ? $magang->tanggal_mulai->translatedFormat('d M Y') : '-') . ' s/d ' . ($magang->tanggal_selesai ? $magang->tanggal_selesai->translatedFormat('d M Y') : '-'),
                'no_surat' => $magang->no_surat ?? '-',
            ] : null,
        ]);
    }

    /**
     * Update alokasi tim dan rumpun jurusan peserta magang.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        abort_unless(auth()->user()->hasRole('super_user'), 403, 'Akses ditolak.');

        $validated = $request->validate([
            'tim_id' => ['nullable', 'exists:tims,id'],
            'jurusan_id' => ['nullable', 'exists:jurusans,id'],
        ], [
            'tim_id.exists' => 'Tim yang dipilih tidak valid atau tidak terdaftar.',
            'jurusan_id.exists' => 'Rumpun jurusan yang dipilih tidak valid atau tidak terdaftar.',
        ]);

        $user = User::role('mahasiswa')
            ->with(['magang.tim', 'mahasiswaProfile.rumpunJurusan'])
            ->findOrFail($id);

        // Validasi: hanya peserta yang memiliki data magang yang bisa dialokasikan tim
        if (!empty($validated['tim_id']) && !$user->magang) {
            return response()->json([
                'message' => 'Peserta belum memiliki periode magang, tidak dapat dialokasikan ke tim.',
                'errors' => [
                    'tim_id' => ['Peserta belum memiliki data periode magang terdaftar.'],
                ],
            ], 422);
        }

        // Update Tim pada tabel magangs
        if ($user->magang) {
            $user->magang->update(['tim_id' => $validated['tim_id'] ?? null]);
        }

        // Update Jurusan pada tabel mahasiswa_profiles (jika disertakan)
        if ($user->mahasiswaProfile && array_key_exists('jurusan_id', $validated)) {
            $user->mahasiswaProfile->update(['jurusan_id' => $validated['jurusan_id']]);
        }

        // Refresh relasi data user
        $user->load(['magang.tim', 'mahasiswaProfile.rumpunJurusan']);

        // Hitung ulang summary data untuk update kartu tanpa reload
        $today = Carbon::today()->toDateString();
        $totalPesertaAktif = KuotaMagang::totalPesertaAktif();

        $timCounts = Tim::where('aktif', true)->orderBy('nama')->get()->map(function ($tim) use ($today) {
            $count = Magang::query()
                ->where('tim_id', $tim->id)
                ->where('status', 'active')
                ->whereDate('tanggal_selesai', '>=', $today)
                ->count();

            return [
                'id' => $tim->id,
                'nama' => $tim->nama,
                'count' => $count,
            ];
        });

        $unassignedCount = Magang::query()
            ->whereNull('tim_id')
            ->where('status', 'active')
            ->whereDate('tanggal_selesai', '>=', $today)
            ->count();

        $kuotaRingkasan = KuotaMagang::ringkasan();

        return response()->json([
            'success' => true,
            'message' => 'Alokasi tim berhasil disimpan.',
            'row' => [
                'id' => $user->id,
                'tim_id' => $user->magang?->tim_id,
                'tim_nama' => $user->magang?->tim?->nama ?? 'Belum dialokasikan',
                'jurusan_id' => $user->mahasiswaProfile?->jurusan_id,
                'jurusan_nama' => $user->mahasiswaProfile?->rumpunJurusan?->nama ?? ($user->mahasiswaProfile?->jurusan ?: '-'),
            ],
            'summary' => [
                'total_aktif' => $totalPesertaAktif,
                'tim_counts' => $timCounts,
                'unassigned_count' => $unassignedCount,
                'kuota_ringkasan' => $kuotaRingkasan,
            ],
        ]);
    }
}
