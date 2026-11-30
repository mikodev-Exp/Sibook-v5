<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Presensi;
use App\Models\User;
use App\Services\ExportRekapService;
use Illuminate\Http\Request;

class PresensiController extends Controller
{
    public function index(Request $request)
    {
        $query = Presensi::with(['user.mahasiswaProfile']);

        // Filter spesifik berdasarkan Mahasiswa terpilih
        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        } elseif ($search = $request->input('search')) {
            $query->whereHas('user', function ($uq) use ($search) {
                $uq->where('name', 'like', "%{$search}%");
            });
        }

        if ($tanggal = $request->input('tanggal')) {
            $query->whereDate('tanggal', $tanggal);
        }

        if ($bulan = $request->input('bulan')) {
            $query->where('tanggal', 'like', "{$bulan}%");
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $presensis = $query->orderBy('tanggal', 'desc')->orderBy('jam_masuk', 'desc')->paginate(15)->withQueryString();

        // Ambil daftar seluruh mahasiswa magang terdaftar (role mahasiswa) untuk opsi dropdown rekap
        $daftarMahasiswa = User::role('mahasiswa')
            ->with('mahasiswaProfile')
            ->orderBy('name', 'asc')
            ->get();

        return view('admin.presensi.index', compact('presensis', 'daftarMahasiswa'));
    }

    public function export(Request $request, ExportRekapService $exportService)
    {
        $termasukLembur = $request->boolean('termasuk_lembur');

        // Jika mahasiswa spesifik dipilih, ekspor dengan format khusus sesuai template rekap_kehadiran.xlsx
        if ($userId = $request->input('user_id')) {
            $user = User::with(['mahasiswaProfile', 'magang', 'presensis', 'presensiLemburs', 'perizinans'])->findOrFail($userId);
            return $exportService->exportRekapKehadiranCustom($user, $termasukLembur, $request->input('bulan'), $request->input('tanggal'));
        }

        $query = Presensi::with(['user.mahasiswaProfile']);

        if ($search = $request->input('search')) {
            $query->whereHas('user', function ($uq) use ($search) {
                $uq->where('name', 'like', "%{$search}%");
            });
        }

        if ($tanggal = $request->input('tanggal')) {
            $query->whereDate('tanggal', $tanggal);
        }

        if ($bulan = $request->input('bulan')) {
            $query->where('tanggal', 'like', "{$bulan}%");
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $presensis = $query->orderBy('tanggal', 'desc')->orderBy('jam_masuk', 'desc')->get();

        return $exportService->exportPresensi($presensis, $termasukLembur);
    }

    /**
     * Export format khusus Rekap Kehadiran sesuai referensi template rekap_kehadiran.xlsx
     * Mendukung ekspor 1 mahasiswa terpilih atau seluruh mahasiswa, dengan filter periode.
     */
    public function exportRekap(Request $request, ExportRekapService $exportService)
    {
        $termasukLembur = $request->boolean('termasuk_lembur');
        $bulan = $request->input('bulan');
        $tanggal = $request->input('tanggal');
        $tanggalMulai = $request->input('tanggal_mulai');
        $tanggalSelesai = $request->input('tanggal_selesai');

        if ($userId = $request->input('user_id')) {
            $user = User::with(['mahasiswaProfile', 'magang', 'presensis', 'presensiLemburs', 'perizinans'])->findOrFail($userId);
            return $exportService->exportRekapKehadiran($user, $termasukLembur, $bulan, $tanggal, $tanggalMulai, $tanggalSelesai);
        }

        return $exportService->exportRekapKehadiran(null, $termasukLembur, $bulan, $tanggal, $tanggalMulai, $tanggalSelesai);
    }
}
