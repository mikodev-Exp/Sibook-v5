<?php

namespace App\Http\Controllers\Pendaftar;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\Request;

class UjianController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $permohonan = $user->permohonanMagang;

        // Generate token otomatis jika belum ada (Untuk testing)
        if ($permohonan && !$permohonan->token_ujian) {
            $permohonan->update(['token_ujian' => rand(100000, 999999)]);
        }

        $gformEsai = Pengaturan::get('ujian.gform_esai', '#');
        $gformTulis = Pengaturan::get('ujian.gform_tulis', '#');

        return view('pendaftar.ujian.index', compact('permohonan', 'gformEsai', 'gformTulis'));
    }

    public function verifyToken(Request $request)
    {
        $request->validate(['token' => 'required|numeric']);
        
        $permohonan = auth()->user()->permohonanMagang;

        if ($request->token == $permohonan->token_ujian) {
            $permohonan->update(['token_verified_at' => now()]);
            return back()->with('success', 'Token berhasil diverifikasi! Akses ujian terbuka.');
        }

        return back()->with('error', 'Token yang Anda masukkan salah. Silakan cek kembali pesan WhatsApp Anda.');
    }
}