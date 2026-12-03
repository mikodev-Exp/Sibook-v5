<?php

namespace App\Http\Controllers\Pendaftar;

use App\Http\Controllers\Controller;
use App\Services\UjianLinkService;
use Illuminate\Http\Request;

class UjianController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $permohonan = $user->permohonanMagang;

        if ($permohonan && !$permohonan->token_ujian) {
            $permohonan->update(['token_ujian' => (string) random_int(100000, 999999)]);
        }

        $linkTkd = $permohonan ? UjianLinkService::resolveLinkFor($permohonan) : null;

        return view('pendaftar.ujian.index', compact('permohonan', 'linkTkd'));
    }

    public function verifyToken(Request $request)
    {
        $request->validate(['token' => 'required|numeric']);

        $permohonan = auth()->user()->permohonanMagang;
        if (!$permohonan) {
            return back()->with('error', 'Data permohonan magang tidak ditemukan.');
        }

        if ($request->token == $permohonan->token_ujian) {
            $permohonan->update(['token_verified_at' => now()]);
            return back()->with('success', 'Token berhasil diverifikasi! Akses ujian terbuka.');
        }

        return back()->with('error', 'Token yang Anda masukkan salah. Silakan cek kembali pesan WhatsApp Anda.');
    }
}
