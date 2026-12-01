<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PresensiLembur;
use App\Models\User;
use App\Services\ExportRekapService;
use Illuminate\Http\Request;

class PresensiLemburController extends Controller
{
    public function index(Request $request)
    {
        $query = PresensiLembur::with(['user.mahasiswaProfile']);

        // Filter Mahasiswa terpilih
        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        } elseif ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%");
                })->orWhere('tim', 'like', "%{$search}%")
                  ->orWhere('alasan', 'like', "%{$search}%");
            });
        }

        // Filter Tanggal
        if ($tanggal = $request->input('tanggal')) {
            $query->whereDate('tanggal', $tanggal);
        }

        // Filter Tim
        if ($tim = $request->input('tim')) {
            $query->where('tim', $tim);
        }

        // Base query statistik yang menyesuaikan filter aktif (mahasiswa, tanggal, tim, search)
        $statsBase = (clone $query);

        // Filter Status
        if ($status = $request->input('status')) {
            if ($status === 'berjalan' || $status === 'aktif') {
                $query->whereIn('status', ['aktif', 'berjalan']);
                $totalLemburSelesai = 0;
                $totalMenitLembur = 0;
                $totalLemburBerjalan = (clone $statsBase)->whereIn('status', ['aktif', 'berjalan'])->count();
            } elseif ($status === 'selesai') {
                $query->where('status', 'selesai');
                $totalLemburSelesai = (clone $statsBase)->where('status', 'selesai')->count();
                $totalMenitLembur = (int) (clone $statsBase)->where('status', 'selesai')->sum('durasi_menit');
                $totalLemburBerjalan = 0;
            } else {
                $query->where('status', $status);
                $totalLemburSelesai = (clone $statsBase)->where('status', 'selesai')->count();
                $totalMenitLembur = (int) (clone $statsBase)->where('status', 'selesai')->sum('durasi_menit');
                $totalLemburBerjalan = (clone $statsBase)->whereIn('status', ['aktif', 'berjalan'])->count();
            }
        } else {
            // Semua status (default)
            $totalLemburSelesai = (clone $statsBase)->where('status', 'selesai')->count();
            $totalMenitLembur = (int) (clone $statsBase)->where('status', 'selesai')->sum('durasi_menit');
            $totalLemburBerjalan = (clone $statsBase)->whereIn('status', ['aktif', 'berjalan'])->count();
        }

        $lemburs = $query->orderBy('tanggal', 'desc')->orderBy('waktu_mulai', 'desc')->paginate(15)->withQueryString();

        // Daftar seluruh mahasiswa magang terdaftar
        $daftarMahasiswa = User::role('mahasiswa')
            ->with('mahasiswaProfile')
            ->orderBy('name', 'asc')
            ->get();

        return view('admin.presensi.lembur', compact(
            'lemburs',
            'daftarMahasiswa',
            'totalLemburSelesai',
            'totalMenitLembur',
            'totalLemburBerjalan'
        ));
    }

    public function export(Request $request, ExportRekapService $exportService)
    {
        $query = PresensiLembur::with(['user.mahasiswaProfile']);

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        } elseif ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%");
                })->orWhere('tim', 'like', "%{$search}%")
                  ->orWhere('alasan', 'like', "%{$search}%");
            });
        }

        if ($tanggal = $request->input('tanggal')) {
            $query->whereDate('tanggal', $tanggal);
        }

        if ($status = $request->input('status')) {
            if ($status === 'berjalan' || $status === 'aktif') {
                $query->whereIn('status', ['aktif', 'berjalan']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($tim = $request->input('tim')) {
            $query->where('tim', $tim);
        }

        $lemburs = $query->orderBy('tanggal', 'desc')->orderBy('waktu_mulai', 'desc')->get();

        return $exportService->exportPresensiLembur($lemburs);
    }
}
