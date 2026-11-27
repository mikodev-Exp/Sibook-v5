<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\PresensiLembur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PresensiLemburController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Cek apakah ada sesi lembur yang sedang berjalan (belum checkout)
        $lemburAktif = $user->presensiLemburs()
            ->where('status', 'aktif')
            ->latest('waktu_mulai')
            ->first();

        // Riwayat lembur dengan filter rentang waktu
        $query = $user->presensiLemburs()->orderBy('waktu_mulai', 'desc');

        if ($dari = $request->input('tanggal_dari')) {
            $query->whereDate('tanggal', '>=', $dari);
        }
        if ($sampai = $request->input('tanggal_sampai')) {
            $query->whereDate('tanggal', '<=', $sampai);
        }

        $riwayatLembur = $query->paginate(10)->withQueryString();

        $totalSesiLembur = $user->presensiLemburs()->count();
        $totalMenitLembur = (int) $user->presensiLemburs()->whereNotNull('durasi_menit')->sum('durasi_menit');

        $timOptions = ['Neraca', 'IPDS', 'Humas', 'Umum', 'Sosial', 'PSS', 'Distribusi', 'POTIK', 'TU', 'Kegiatan Lainnya'];

        return view('mahasiswa.presensi.lembur', compact(
            'lemburAktif', 'riwayatLembur', 'totalSesiLembur', 'totalMenitLembur', 'timOptions'
        ));
    }

    public function storeMulai(Request $request)
    {
        $request->validate([
            'tim'    => 'required|string|max:100',
            'alasan' => 'required|string|max:1000',
        ]);

        $user = Auth::user();

        // Pastikan tidak ada lembur aktif ganda
        $adaLemburAktif = $user->presensiLemburs()->where('status', 'aktif')->exists();
        if ($adaLemburAktif) {
            return back()->with('error', 'Anda masih memiliki sesi presensi lembur yang sedang aktif. Silakan lakukan presensi selesai lembur terlebih dahulu.');
        }

        PresensiLembur::create([
            'user_id'     => $user->id,
            'tanggal'     => today(),
            'tim'         => $request->tim,
            'alasan'      => $request->alasan,
            'waktu_mulai' => now(),
            'status'      => 'aktif',
        ]);

        return back()->with('success', 'Presensi mulai lembur berhasil dicatat. Selamat bertugas!');
    }

    public function storeSelesai(Request $request, PresensiLembur $lembur)
    {
        if ($lembur->user_id !== Auth::id()) {
            abort(403);
        }

        if ($lembur->status !== 'aktif') {
            return back()->with('error', 'Sesi lembur ini sudah selesai atau tidak aktif.');
        }

        $request->validate([
            'link_bukti_foto' => 'required|url|max:2048',
        ], [
            'link_bukti_foto.required' => 'Wajib mengisi tautan link Google Drive bukti foto kegiatan lembur saat presensi pulang.',
            'link_bukti_foto.url'      => 'Format tautan bukti foto harus berupa URL yang valid (misal: link Google Drive).',
        ]);

        $waktuSelesai = now();
        $durasi = (int) $lembur->waktu_mulai->diffInMinutes($waktuSelesai);

        $lembur->update([
            'waktu_selesai'   => $waktuSelesai,
            'durasi_menit'    => $durasi > 0 ? $durasi : 1,
            'link_bukti_foto' => $request->link_bukti_foto,
            'status'          => 'selesai',
        ]);

        return back()->with('success', 'Presensi selesai lembur berhasil dicatat. Terima kasih atas dedikasi Anda!');
    }
}
