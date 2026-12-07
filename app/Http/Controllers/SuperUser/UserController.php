<?php

namespace App\Http\Controllers\SuperUser;

use App\Enums\StatusMagang;
use App\Enums\StatusPermohonan;
use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Magang;
use App\Models\PermohonanDokumen;
use App\Models\PermohonanMagang;
use App\Models\Tim;
use App\Models\User;
use App\Services\KuotaMagang;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
                        'jurusan', 'jurusan_id', 'angkatan', 'jenis_kelamin', 'tanggal_lahir',
                        'no_hp', 'nama_dosen_pembimbing', 'no_hp_dosen_pembimbing',
                        'username_ig', 'status_konversi', 'device', 'punya_bpjs', 'asuransi_kegiatan', 'link_bukti_asuransi', 'link_pasfoto'
                    ]);
                },
                'mahasiswaProfile.rumpunJurusan',
                'magang.tim',
                'permohonanMagang.dokumens',
            ])
            ->findOrFail($id);

        $profile = $user->mahasiswaProfile;
        $magang = $user->magang;
        $permohonan = $user->permohonanMagang;

        return response()->json($this->buildUserPayload($user, $profile, $magang, $permohonan));
    }

    /**
     * Susun payload JSON detail lengkap mahasiswa (akun, profil, pendaftaran, dan masa magang).
     *
     * @return array<string, mixed>
     */
    protected function buildUserPayload(User $user, $profile, $magang, $permohonan): array
    {
        $statusMagang = 'Belum Ada';
        $statusColor = 'gray';
        $rawStatus = $magang?->status instanceof StatusMagang
            ? $magang->status->value
            : (string) ($magang?->status ?? '');

        if ($magang) {
            $isCompleted = ($rawStatus === 'completed' || ($magang->tanggal_selesai && now()->gt($magang->tanggal_selesai)));
            if ($isCompleted) {
                $statusMagang = 'Periode Selesai';
                $statusColor = 'zinc';
            } elseif ($rawStatus === 'active') {
                $statusMagang = 'Aktif';
                $statusColor = 'emerald';
            } else {
                $statusMagang = $magang->status instanceof StatusMagang
                    ? $magang->status->label()
                    : ucfirst($rawStatus);
                $statusColor = 'amber';
            }
        }

        $hasAsuransi = $profile ? (bool) ($profile->punya_bpjs || ($profile->asuransi_kegiatan && $profile->asuransi_kegiatan !== 'Tidak memiliki asuransi kesehatan')) : false;

        $permohonanStatusRaw = $permohonan?->status instanceof StatusPermohonan
            ? $permohonan->status->value
            : (string) ($permohonan?->status ?? '');
        $permohonanStatusLabel = $permohonan?->status instanceof StatusPermohonan
            ? $permohonan->status->label()
            : ($permohonanStatusRaw !== '' ? ucfirst($permohonanStatusRaw) : '-');
        $berkasDokumen = $permohonan?->dokumens?->firstWhere('jenis', 'berkas_gabungan')
            ?? $permohonan?->dokumens?->first();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'profile' => $profile ? [
                'nim' => $profile->nim ?? '',
                'universitas' => $profile->universitas ?? '',
                'program_studi' => $profile->program_studi ?? '',
                'jurusan_id' => $profile->jurusan_id,
                'rumpun_jurusan' => $profile->rumpunJurusan?->nama ?? ($profile->jurusan ?: '-'),
                'angkatan' => $profile->angkatan ?? '',
                'jenis_kelamin' => $profile->jenis_kelamin ?? '',
                'tanggal_lahir' => $profile->tanggal_lahir ? $profile->tanggal_lahir->translatedFormat('d F Y') : '-',
                'tanggal_lahir_iso' => $profile->tanggal_lahir ? $profile->tanggal_lahir->format('Y-m-d') : '',
                'no_hp' => $profile->no_hp ?? '',
                'nama_dosen_pembimbing' => $profile->nama_dosen_pembimbing ?? '',
                'no_hp_dosen_pembimbing' => $profile->no_hp_dosen_pembimbing ?? '',
                'username_ig' => $profile->username_ig ?? '',
                'status_konversi' => $profile->status_konversi ? '1' : '0',
                'device' => $profile->device ?? '',
                'punya_bpjs' => (bool) $profile->punya_bpjs,
                'asuransi_kegiatan' => $hasAsuransi,
                'asuransi_pilihan' => $hasAsuransi ? 'ya' : 'tidak',
                'asuransi_label' => $profile->asuransi_kegiatan ?? ($hasAsuransi ? 'Memiliki asuransi kesehatan' : 'Tidak memiliki asuransi kesehatan'),
                'link_bukti_asuransi' => $profile->link_bukti_asuransi ?? '',
                'link_pasfoto' => $profile->link_pasfoto ?? '',
            ] : null,
            'permohonan' => $permohonan ? [
                'id' => $permohonan->id,
                'tanggal_mulai_rencana' => $permohonan->tanggal_mulai_rencana ? $permohonan->tanggal_mulai_rencana->format('Y-m-d') : '',
                'tanggal_selesai_rencana' => $permohonan->tanggal_selesai_rencana ? $permohonan->tanggal_selesai_rencana->format('Y-m-d') : '',
                'status' => $permohonanStatusRaw,
                'status_label' => $permohonanStatusLabel,
                'link_berkas' => $berkasDokumen?->path ?? '',
                'catatan_admin' => $permohonan->catatan_admin ?? '',
                'catatan_superuser' => $permohonan->catatan_superuser ?? '',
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
                'tanggal_mulai_iso' => $magang->tanggal_mulai ? $magang->tanggal_mulai->format('Y-m-d') : '',
                'tanggal_selesai_iso' => $magang->tanggal_selesai ? $magang->tanggal_selesai->format('Y-m-d') : '',
                'periode' => ($magang->tanggal_mulai ? $magang->tanggal_mulai->translatedFormat('d M Y') : '-') . ' s/d ' . ($magang->tanggal_selesai ? $magang->tanggal_selesai->translatedFormat('d M Y') : '-'),
                'no_surat' => $magang->no_surat ?? '',
            ] : null,
        ];
    }

    /**
     * Update data akun, profil mahasiswa, pendaftaran magang, masa magang, serta alokasi tim.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        abort_unless(auth()->user()->hasRole('super_user'), 403, 'Akses ditolak.');

        $user = User::role('mahasiswa')
            ->with(['magang.tim', 'mahasiswaProfile.rumpunJurusan', 'permohonanMagang.dokumens'])
            ->findOrFail($id);

        $validated = $request->validate([
            // Akun user
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],

            // Profil mahasiswa
            'nim' => ['nullable', 'string', 'max:50'],
            'universitas' => ['nullable', 'string', 'max:255'],
            'program_studi' => ['nullable', 'string', 'max:255'],
            'jurusan_id' => ['nullable', 'exists:jurusans,id'],
            'angkatan' => ['nullable', 'string', 'max:20'],
            'jenis_kelamin' => ['nullable', 'string', 'in:Laki-laki,Perempuan'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'nama_dosen_pembimbing' => ['nullable', 'string', 'max:255'],
            'no_hp_dosen_pembimbing' => ['nullable', 'string', 'max:30'],
            'username_ig' => ['nullable', 'string', 'max:100'],
            'status_konversi' => ['nullable', 'in:0,1'],
            'device' => ['nullable', 'string', 'max:100'],
            'link_pasfoto' => ['nullable', 'url', 'max:2048'],
            'memiliki_asuransi' => ['nullable', 'in:ya,tidak'],
            'link_bukti_asuransi' => ['nullable', 'required_if:memiliki_asuransi,ya', 'url', 'max:2048'],

            // Data pendaftaran / permohonan magang
            'tanggal_mulai_rencana' => ['nullable', 'date'],
            'tanggal_selesai_rencana' => ['nullable', 'date', 'after_or_equal:tanggal_mulai_rencana'],
            'permohonan_status' => ['nullable', 'string', 'in:draft,submitted,reviewed_by_admin,approved,rejected,cancelled'],
            'catatan_superuser' => ['nullable', 'string', 'max:2000'],
            'link_berkas' => ['nullable', 'string', 'max:2048'],

            // Data masa magang & tim
            'tim_id' => ['nullable', 'exists:tims,id'],
            'magang_tanggal_mulai' => ['nullable', 'date'],
            'magang_tanggal_selesai' => ['nullable', 'date', 'after_or_equal:magang_tanggal_mulai'],
            'magang_status' => ['nullable', 'string', 'in:active,completed,terminated'],
            'no_surat' => ['nullable', 'string', 'max:255'],
        ], [
            'tim_id.exists' => 'Tim yang dipilih tidak valid atau tidak terdaftar.',
            'jurusan_id.exists' => 'Rumpun jurusan yang dipilih tidak valid atau tidak terdaftar.',
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'magang_tanggal_selesai.after_or_equal' => 'Tanggal selesai masa magang tidak boleh lebih awal dari tanggal mulai.',
            'tanggal_selesai_rencana.after_or_equal' => 'Tanggal selesai rencana tidak boleh lebih awal dari tanggal mulai.',
            'link_bukti_asuransi.required_if' => 'Link bukti asuransi wajib diisi jika mahasiswa memiliki asuransi kesehatan.',
        ]);

        // Validasi: jika tidak mengisi tanggal masa magang dan belum punya record magang, tidak bisa set tim saja
        $hasMagangDates = ! empty($validated['magang_tanggal_mulai']) && ! empty($validated['magang_tanggal_selesai']);
        if (! empty($validated['tim_id']) && ! $user->magang && ! $hasMagangDates) {
            return response()->json([
                'message' => 'Peserta belum memiliki periode magang, tidak dapat dialokasikan ke tim.',
                'errors' => [
                    'tim_id' => ['Peserta belum memiliki data periode magang terdaftar.'],
                ],
            ], 422);
        }

        // Validasi jika hanya satu tanggal magang yang diisi
        if (array_key_exists('magang_tanggal_mulai', $validated) || array_key_exists('magang_tanggal_selesai', $validated)) {
            $mulaiCek = $validated['magang_tanggal_mulai'] ?? $user->magang?->tanggal_mulai?->format('Y-m-d');
            $selesaiCek = $validated['magang_tanggal_selesai'] ?? $user->magang?->tanggal_selesai?->format('Y-m-d');
            if (($mulaiCek && ! $selesaiCek) || (! $mulaiCek && $selesaiCek)) {
                return response()->json([
                    'message' => 'Tanggal mulai dan tanggal selesai masa magang harus diisi berpasangan.',
                    'errors' => [
                        'magang_tanggal_selesai' => ['Tanggal mulai dan tanggal selesai masa magang harus diisi berpasangan.'],
                    ],
                ], 422);
            }
        }

        DB::transaction(function () use ($user, $validated, $hasMagangDates) {
            // 1. Update Akun User
            $userUpdates = array_intersect_key($validated, array_flip(['name', 'email']));
            if (! empty($userUpdates)) {
                $user->update($userUpdates);
            }

            // 2. Update Profil Mahasiswa
            $profileFields = [
                'universitas', 'program_studi', 'jurusan_id',
                'jenis_kelamin', 'tanggal_lahir', 'no_hp', 'nama_dosen_pembimbing',
                'no_hp_dosen_pembimbing', 'device', 'link_pasfoto',
            ];
            $profileUpdates = array_intersect_key($validated, array_flip($profileFields));
            if (array_key_exists('status_konversi', $validated) && $validated['status_konversi'] !== null && $validated['status_konversi'] !== '') {
                $profileUpdates['status_konversi'] = ((string) $validated['status_konversi']) === '1';
            }
            if (array_key_exists('username_ig', $validated)) {
                $profileUpdates['username_ig'] = $validated['username_ig'] !== null
                    ? ltrim(trim($validated['username_ig']), '@')
                    : null;
            }
            if (array_key_exists('memiliki_asuransi', $validated)) {
                $punyaAsuransi = $validated['memiliki_asuransi'] === 'ya';
                $profileUpdates['punya_bpjs'] = $punyaAsuransi;
                $profileUpdates['asuransi_kegiatan'] = $punyaAsuransi
                    ? 'Memiliki asuransi kesehatan'
                    : 'Tidak memiliki asuransi kesehatan';
                $profileUpdates['link_bukti_asuransi'] = $punyaAsuransi
                    ? ($validated['link_bukti_asuransi'] ?? null)
                    : null;
            }

            if (! empty($profileUpdates)) {
                $user->mahasiswaProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    $profileUpdates
                );
            }

            // 3. Update Data Pendaftaran / Permohonan Magang
            $permohonanUpdates = [];
            if (array_key_exists('tanggal_mulai_rencana', $validated)) {
                $permohonanUpdates['tanggal_mulai_rencana'] = $validated['tanggal_mulai_rencana'];
            }
            if (array_key_exists('tanggal_selesai_rencana', $validated)) {
                $permohonanUpdates['tanggal_selesai_rencana'] = $validated['tanggal_selesai_rencana'];
            }
            if (! empty($validated['permohonan_status'])) {
                $permohonanUpdates['status'] = $validated['permohonan_status'];
            }
            if (array_key_exists('catatan_superuser', $validated)) {
                $permohonanUpdates['catatan_superuser'] = $validated['catatan_superuser'];
            }

            $permohonan = $user->permohonanMagang;
            if ($permohonan && ! empty($permohonanUpdates)) {
                $permohonan->update($permohonanUpdates);
            } elseif (! $permohonan && ! empty($permohonanUpdates['tanggal_mulai_rencana']) && ! empty($permohonanUpdates['tanggal_selesai_rencana'])) {
                $permohonan = PermohonanMagang::create(array_merge([
                    'user_id' => $user->id,
                    'status' => $permohonanUpdates['status'] ?? StatusPermohonan::Approved->value,
                ], $permohonanUpdates));
            }

            if ($permohonan && array_key_exists('link_berkas', $validated) && $validated['link_berkas'] !== null && trim($validated['link_berkas']) !== '') {
                $dokumen = $permohonan->dokumens()->where('jenis', 'berkas_gabungan')->first();
                if ($dokumen) {
                    $dokumen->update(['path' => trim($validated['link_berkas'])]);
                } else {
                    PermohonanDokumen::create([
                        'permohonan_id' => $permohonan->id,
                        'jenis' => 'berkas_gabungan',
                        'nama_asli' => 'Tautan Berkas Persyaratan (Google Drive)',
                        'path' => trim($validated['link_berkas']),
                    ]);
                }
            }

            // 4. Update Masa Magang & Tim
            $magang = $user->magang;
            $magangUpdates = [];
            if (array_key_exists('tim_id', $validated)) {
                $magangUpdates['tim_id'] = $validated['tim_id'] ?? null;
            }
            if (array_key_exists('no_surat', $validated)) {
                $magangUpdates['no_surat'] = $validated['no_surat'];
            }
            if ($hasMagangDates) {
                $mulai = Carbon::parse($validated['magang_tanggal_mulai']);
                $selesai = Carbon::parse($validated['magang_tanggal_selesai']);
                $magangUpdates['tanggal_mulai'] = $mulai;
                $magangUpdates['tanggal_selesai'] = $selesai;

                $reqStatus = $validated['magang_status']
                    ?? ($magang?->status instanceof StatusMagang ? $magang->status->value : ($magang?->status ?? StatusMagang::Active->value));

                if ($reqStatus === StatusMagang::Active->value && today()->gt($selesai)) {
                    $reqStatus = StatusMagang::Completed->value;
                }
                $magangUpdates['status'] = $reqStatus;
            } elseif (! empty($validated['magang_status']) && $magang) {
                $reqStatus = $validated['magang_status'];
                if ($reqStatus === StatusMagang::Active->value && $magang->tanggal_selesai && today()->gt($magang->tanggal_selesai)) {
                    $reqStatus = StatusMagang::Completed->value;
                }
                $magangUpdates['status'] = $reqStatus;
            }

            if ($magang && ! empty($magangUpdates)) {
                $magang->update($magangUpdates);
            } elseif (! $magang && $hasMagangDates) {
                Magang::create(array_merge([
                    'user_id' => $user->id,
                    'status' => $magangUpdates['status'] ?? StatusMagang::Active->value,
                ], $magangUpdates));
            }
        });

        // Refresh relasi data user
        $user->refresh();
        $user->load(['magang.tim', 'mahasiswaProfile.rumpunJurusan', 'permohonanMagang.dokumens']);
        $payload = $this->buildUserPayload($user, $user->mahasiswaProfile, $user->magang, $user->permohonanMagang);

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
            'message' => 'Data mahasiswa dan masa magang berhasil diperbarui.',
            'user' => $payload,
            'row' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'universitas' => $user->mahasiswaProfile?->universitas ?: '-',
                'program_studi' => $user->mahasiswaProfile?->program_studi ?: '-',
                'tim_id' => $user->magang?->tim_id,
                'tim_nama' => $user->magang?->tim?->nama ?? 'Belum dialokasikan',
                'jurusan_id' => $user->mahasiswaProfile?->jurusan_id,
                'jurusan_nama' => $user->mahasiswaProfile?->rumpunJurusan?->nama ?? ($user->mahasiswaProfile?->jurusan ?: '-'),
                'tanggal_mulai' => $payload['magang']['tanggal_mulai'] ?? '-',
                'tanggal_selesai' => $payload['magang']['tanggal_selesai'] ?? '-',
                'status_label' => $payload['magang']['status_label'] ?? '-',
                'status_color' => $payload['magang']['status_color'] ?? 'gray',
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
