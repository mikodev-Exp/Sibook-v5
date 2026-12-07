<?php

namespace App\Http\Controllers\SuperUser;

use App\Http\Controllers\Controller;
use App\Models\PermohonanMagang;
use App\Services\UjianLinkService;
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

        $examLinks = UjianLinkService::getLinks();
        $spsLinks = UjianLinkService::getSpsLinks();
        $activeLinkCount = count(UjianLinkService::getActiveLinks());

        return view('superuser.ujian.index', compact('permohonan', 'examLinks', 'spsLinks', 'activeLinkCount'));
    }

    public function updateLinks(Request $request)
    {
        $validated = $request->validate([
            'links'       => ['required', 'array'],
            'links.1'     => ['nullable', 'url', 'max:1000'],
            'links.2'     => ['nullable', 'url', 'max:1000'],
            'links.3'     => ['nullable', 'url', 'max:1000'],
            'links.4'     => ['nullable', 'url', 'max:1000'],
            'sps_links'   => ['nullable', 'array'],
            'sps_links.1' => ['nullable', 'url', 'max:1000'],
            'sps_links.2' => ['nullable', 'url', 'max:1000'],
            'sps_links.3' => ['nullable', 'url', 'max:1000'],
            'sps_links.4' => ['nullable', 'url', 'max:1000'],
        ], [
            'links.*.url'     => 'Setiap link ujian harus berupa URL yang valid (diawali http:// atau https://).',
            'sps_links.*.url' => 'Setiap link SPS harus berupa URL yang valid (diawali http:// atau https://).',
        ]);

        UjianLinkService::saveLinks($validated['links']);

        if (array_key_exists('sps_links', $validated)) {
            UjianLinkService::saveSpsLinks($validated['sps_links'] ?? []);
        }

        $activeCount = count(UjianLinkService::getActiveLinks());

        return redirect()
            ->route('superuser.ujian.index')
            ->with('success', "Link Tes Kemampuan Dasar ({$activeCount} link aktif) dan Link SPS berhasil disimpan.");
    }

    public function show(PermohonanMagang $permohonan)
    {
        return view('superuser.ujian.form', compact('permohonan'));
    }

    public function update(Request $request, PermohonanMagang $permohonan)
    {
        $request->validate([
            'nilai_tkd'        => 'nullable|integer|min:0|max:100',
            'status_ujian_tkd' => 'required|in:pending,lulus,gagal',
            'nilai_interview'  => 'nullable|integer|min:0|max:100',
            'status_interview' => 'required|in:pending,lulus,gagal',
        ]);

        $permohonan->update([
            'nilai_esai'         => $request->nilai_tkd,
            'nilai_tulis'        => $request->nilai_tkd,
            'nilai_interview'    => $request->nilai_interview,
            'status_ujian_esai'  => $request->status_ujian_tkd,
            'status_ujian_tulis' => $request->status_ujian_tkd,
            'status_interview'   => $request->status_interview,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Hasil seleksi berhasil diperbarui!',
            ]);
        }

        return redirect()->route('superuser.ujian.index')->with('success', 'Hasil seleksi berhasil diperbarui!');
    }

    public function regenerateToken(PermohonanMagang $permohonan)
    {
        // Generate token 6 digit baru
        $tokenBaru = random_int(100000, 999999);
        $permohonan->update(['token_ujian' => $tokenBaru]);

        return back()->with('success', 'Token ujian berhasil diperbarui menjadi: ' . $tokenBaru);
    }
}
