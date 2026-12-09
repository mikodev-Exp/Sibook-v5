<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Logbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogbookController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Statistik
        $totalLogbook = $user->logbooks()->count();
        $selesai = $user->logbooks()->where('status', '!=', 'draft')->count();
        $belumSelesai = $user->logbooks()->where('status', 'draft')->count();

        // Query Utama (TANPA filter parent_id)
        $query = $user->logbooks();

        // Filter Tanggal & GSBPM (Milik Teman Anda)
        if ($dari = $request->input('tanggal_dari')) {
            $query->whereDate('tanggal', '>=', $dari);
        }
        if ($sampai = $request->input('tanggal_sampai')) {
            $query->whereDate('tanggal', '<=', $sampai);
        }
        if ($gsbpm = $request->input('gsbpm')) {
            $query->where('jenis_gsbpm', $gsbpm);
        }

        $riwayat = $query->orderBy('tanggal', 'desc')
            ->orderBy('jam_mulai', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Ringkasan jam terpakai (Milik Teman Anda)
        $occupiedByDate = Logbook::occupiedSummaryByDate($user->id);
        $todayKey = today()->format('Y-m-d');
        $defaultJamMulai = $occupiedByDate[$todayKey]['next_start'] ?? '08:00';
        if ($defaultJamMulai === '') {
            $defaultJamMulai = '08:00';
        }

        // Hapus variabel $drafts karena fitur Lanjutkan sudah dihapus

        return view('mahasiswa.logbook.index', compact(
            'totalLogbook',
            'selesai',
            'belumSelesai',
            'riwayat',
            'occupiedByDate',
            'defaultJamMulai'
        ));
    }

    public function create(Request $request)
    {
        $mode = 'create'; // Hanya ada mode create

        $occupiedByDate = Logbook::occupiedSummaryByDate(Auth::id());
        $todayKey = today()->format('Y-m-d');
        $defaultJamMulai = $occupiedByDate[$todayKey]['next_start'] ?? '08:00';
        if ($defaultJamMulai === '') {
            $defaultJamMulai = '08:00';
        }

        return view('mahasiswa.logbook.form', compact('mode', 'occupiedByDate', 'defaultJamMulai'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tim' => 'required|string',
            'jenis_gsbpm' => 'required|string',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'nullable|required_if:is_selesai,1',
            'kegiatan' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'link_bukti' => 'required|url|max:2048',
            'is_selesai' => 'required|boolean'
        ]);

        $isSelesai = (bool) $request->is_selesai;
        $jamSelesaiInput = $request->jam_selesai;

        if ($timeError = $this->validateTimeOrder($request->jam_mulai, $jamSelesaiInput, $isSelesai)) {
            return back()->withErrors($timeError['errors'])->with('error', $timeError['message'])->withInput();
        }

        // Cek Bentrok Waktu (Milik Teman Anda)
        $conflict = Logbook::findTimeConflict(
            Auth::id(),
            $request->tanggal,
            $request->jam_mulai,
            $jamSelesaiInput
        );

        if ($conflict) {
            $message = Logbook::buildConflictMessage($conflict);
            return back()->withErrors(['jam_mulai' => $message])->with('error', $message)->withInput();
        }

        $status = $isSelesai ? 'submitted' : 'draft';

        Auth::user()->logbooks()->create([
            'tanggal' => $request->tanggal,
            'tim' => $request->tim,
            'jenis_gsbpm' => $request->jenis_gsbpm,
            'jam_mulai' => $request->jam_mulai,
            'jam_selesai' => $isSelesai ? $jamSelesaiInput : null,
            'kegiatan' => $request->kegiatan,
            'deskripsi' => $request->deskripsi,
            'link_bukti' => $request->link_bukti,
            'status' => $status,
            'parent_id' => null, // Dipastikan null karena fitur lanjutkan dihapus
        ]);

        $pesan = $isSelesai ? 'Logbook berhasil diselesaikan!' : 'Logbook disimpan sebagai draf.';
        return redirect()->route('mahasiswa.logbook.index')->with('success', $pesan);
    }

    public function edit(Request $request, Logbook $logbook)
    {
        if ($logbook->user_id !== Auth::id()) abort(403);
        $mode = 'edit';
        $occupiedByDate = Logbook::occupiedSummaryByDate(Auth::id());
        $defaultJamMulai = $logbook->jam_mulai ? substr($logbook->jam_mulai, 0, 5) : '08:00';

        return view('mahasiswa.logbook.form', compact('logbook', 'mode', 'occupiedByDate', 'defaultJamMulai'));
    }

    public function update(Request $request, Logbook $logbook)
    {
        if ($logbook->user_id !== Auth::id()) abort(403);

        $request->validate([
            'tim' => 'required|string',
            'jenis_gsbpm' => 'required|string',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'nullable|required_if:is_selesai,1',
            'kegiatan' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'link_bukti' => 'required|url|max:2048',
            'is_selesai' => 'required|boolean'
        ]);

        $isSelesai = (bool) $request->is_selesai;
        $jamSelesaiInput = $request->jam_selesai;

        if ($timeError = $this->validateTimeOrder($request->jam_mulai, $jamSelesaiInput, $isSelesai)) {
            return back()->withErrors($timeError['errors'])->with('error', $timeError['message'])->withInput();
        }

        // Cek Bentrok Waktu (Milik Teman Anda)
        $conflict = Logbook::findTimeConflict(
            Auth::id(),
            $request->tanggal,
            $request->jam_mulai,
            $jamSelesaiInput,
            $logbook->id
        );

        if ($conflict) {
            $message = Logbook::buildConflictMessage($conflict);
            return back()->withErrors(['jam_mulai' => $message])->with('error', $message)->withInput();
        }

        $status = $isSelesai ? 'submitted' : 'draft';

        $logbook->update([
            'tanggal' => $request->tanggal,
            'tim' => $request->tim,
            'jenis_gsbpm' => $request->jenis_gsbpm,
            'jam_mulai' => $request->jam_mulai,
            'jam_selesai' => $isSelesai ? $jamSelesaiInput : null,
            'kegiatan' => $request->kegiatan,
            'deskripsi' => $request->deskripsi,
            'link_bukti' => $request->link_bukti,
            'status' => $status,
        ]);

        return redirect()->route('mahasiswa.logbook.index')->with('success', 'Logbook berhasil diperbarui!');
    }

    public function destroy(Logbook $logbook)
    {
        if ($logbook->user_id !== Auth::id()) abort(403);
        $logbook->delete();
        return redirect()->route('mahasiswa.logbook.index')->with('success', 'Logbook berhasil dihapus!');
    }

    /**
     * Validasi format dan urutan jam_mulai vs jam_selesai.
     */
    protected function validateTimeOrder(string $jamMulai, ?string $jamSelesai, bool $isSelesai): ?array
    {
        $startMinutes = Logbook::parseTimeToMinutes($jamMulai);
        if ($startMinutes === null) {
            $message = 'Format jam mulai tidak valid.';
            return ['errors' => ['jam_mulai' => $message], 'message' => $message];
        }

        if ($isSelesai || ($jamSelesai !== null && trim($jamSelesai) !== '')) {
            $endMinutes = Logbook::parseTimeToMinutes($jamSelesai);
            if ($endMinutes === null) {
                $message = 'Format jam selesai tidak valid.';
                return ['errors' => ['jam_selesai' => $message], 'message' => $message];
            }

            if ($endMinutes <= $startMinutes) {
                $message = 'Jam selesai harus lebih besar dari jam mulai.';
                return ['errors' => ['jam_selesai' => $message], 'message' => $message];
            }
        }

        return null;
    }
}