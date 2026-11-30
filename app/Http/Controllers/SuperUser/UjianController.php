<?php

namespace App\Http\Controllers\SuperUser;

use App\Http\Controllers\Controller;
use App\Models\PermohonanMagang;
use Illuminate\Http\Request;

class UjianController extends Controller
{
    public function index()
    {
        // Ambil pendaftar yang belum di-reject
        $permohonan = PermohonanMagang::with('user.mahasiswaProfile')
            ->whereIn('status', ['submitted', 'reviewed_by_admin', 'approved'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('superuser.ujian.index', compact('permohonan'));
    }

    public function show(PermohonanMagang $permohonan)
    {
        return view('superuser.ujian.form', compact('permohonan'));
    }

    public function update(Request $request, PermohonanMagang $permohonan)
    {
        $request->validate([
            'nilai_esai' => 'nullable|integer|min:0|max:100',
            'nilai_tulis' => 'nullable|integer|min:0|max:100',
            'nilai_interview' => 'nullable|integer|min:0|max:100',
            'status_ujian_esai' => 'required|in:pending,lulus,gagal',
            'status_ujian_tulis' => 'required|in:pending,lulus,gagal',
            'status_interview' => 'required|in:pending,lulus,gagal',
        ]);

        $permohonan->update([
            'nilai_esai' => $request->nilai_esai,
            'nilai_tulis' => $request->nilai_tulis,
            'nilai_interview' => $request->nilai_interview,
            'status_ujian_esai' => $request->status_ujian_esai,
            'status_ujian_tulis' => $request->status_ujian_tulis,
            'status_interview' => $request->status_interview,
        ]);

        return redirect()->route('superuser.ujian.index')->with('success', 'Hasil ujian berhasil diperbarui!');
    }

    public function regenerateToken(PermohonanMagang $permohonan)
    {
        // Generate token 6 digit baru
        $tokenBaru = rand(100000, 999999);
        $permohonan->update(['token_ujian' => $tokenBaru]);

        return back()->with('success', 'Token ujian berhasil diperbarui menjadi: ' . $tokenBaru);
    }
}