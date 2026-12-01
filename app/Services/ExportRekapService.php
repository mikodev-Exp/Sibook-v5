<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportRekapService
{
    /**
     * Export individual student internship recap (Profile, Stats, Attendance, Logbook)
     */
    public function exportLaporanMahasiswa(User $user, ?string $bulan = null): StreamedResponse
    {
        $user->load(['mahasiswaProfile', 'magang']);

        // Query presensis
        $presensiQuery = $user->presensis()->orderBy('tanggal', 'asc');
        if ($bulan) {
            $presensiQuery->where('tanggal', 'like', "{$bulan}%");
        }
        $presensis = $presensiQuery->get();

        // Query logbooks
        $logbookQuery = $user->logbooks()->orderBy('tanggal', 'asc');
        if ($bulan) {
            $logbookQuery->where('tanggal', 'like', "{$bulan}%");
        }
        $logbooks = $logbookQuery->get();

        // Calculate statistics
        $totalHadir = $user->presensis()->where('status', 'hadir')->count();
        $totalTerlambat = $user->presensis()->where('status', 'terlambat')->count();
        $totalMenitTerlambat = $user->totalMenitTerlambat($bulan);
        $totalIzin = $user->presensis()->where('status', 'izin')->count() 
            + $user->perizinans()->where('status', 'approved')->count();
        $totalSakit = $user->presensis()->where('status', 'sakit')->count();
        $totalAlpha = $user->presensis()->where('status', 'alpha')->count();
        $totalPresensi = $user->presensis()->count();
        $rateKehadiran = $totalPresensi > 0 ? round((($totalHadir + $totalTerlambat) / $totalPresensi) * 100, 1) : 0;
        $totalLogbook = $user->logbooks()->count();

        $spreadsheet = new Spreadsheet();

        // ================= SHEET 1: REKAP KEHADIRAN =================
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Rekap Kehadiran');
        $sheet1->setShowGridLines(true);

        // Header Title
        $sheet1->setCellValue('A1', 'BADAN PUSAT STATISTIK KOTA SURABAYA');
        $sheet1->setCellValue('A2', 'LAPORAN REKAP KEHADIRAN MAHASISWA MAGANG');
        $sheet1->setCellValue('A3', 'Diekspor pada: ' . now()->translatedFormat('d F Y H:i') . ' WIB');

        $sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF111827'));
        $sheet1->getStyle('A2')->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFE06D28'));
        $sheet1->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF6B7280'));

        // Profile Box
        $profile = $user->mahasiswaProfile;
        $magang = $user->magang;

        $sheet1->setCellValue('A5', 'Nama Mahasiswa');
        $sheet1->setCellValue('B5', ': ' . $user->name);
        $sheet1->setCellValue('D5', 'Universitas');
        $sheet1->setCellValue('E5', ': ' . ($profile->universitas ?? '-'));

        $sheet1->setCellValue('A6', 'NIM');
        $sheet1->setCellValue('B6', ': ' . ($profile->nim ?? '-'));
        $sheet1->setCellValue('D6', 'Program Studi');
        $sheet1->setCellValue('E6', ': ' . ($profile->program_studi ?? ($profile->jurusan ?? '-')));

        $sheet1->setCellValue('A7', 'Email');
        $sheet1->setCellValue('B7', ': ' . $user->email);
        $sheet1->setCellValue('D7', 'Periode Magang');
        $sheet1->setCellValue('E7', ': ' . ($magang ? \Carbon\Carbon::parse($magang->tanggal_mulai)->format('d/m/Y') . ' - ' . \Carbon\Carbon::parse($magang->tanggal_selesai)->format('d/m/Y') : '-'));

        $sheet1->getStyle('A5:A7')->getFont()->setBold(true);
        $sheet1->getStyle('D5:D7')->getFont()->setBold(true);

        // Statistik Kehadiran Box (Hadir, Izin, Alpha)
        $sheet1->setCellValue('A9', 'STATISTIK KEHADIRAN:');
        $sheet1->getStyle('A9')->getFont()->setBold(true)->setSize(11);

        $statHeaders = ['Hadir', 'Hari Terlambat', 'Tanggungan Terlambat', 'Izin / Sakit', 'Alpha', 'Total Presensi', 'Persentase Kehadiran', 'Total Logbook'];
        $statValues = [
            $totalHadir,
            $totalTerlambat,
            $totalMenitTerlambat . ' menit',
            $totalIzin + $totalSakit,
            $totalAlpha,
            $totalPresensi,
            $rateKehadiran . '%',
            $totalLogbook
        ];

        foreach ($statHeaders as $idx => $label) {
            $col = chr(65 + $idx);
            $sheet1->setCellValue($col . '10', $label);
            $sheet1->setCellValue($col . '11', $statValues[$idx]);
        }

        $sheet1->getStyle('A10:H10')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet1->getStyle('A11:H11')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);

        // Tabel Detail Presensi
        $sheet1->setCellValue('A13', 'RIWAYAT PRESENSI HARIAN:');
        $sheet1->getStyle('A13')->getFont()->setBold(true)->setSize(11);

        $tableHeaders = ['No', 'Tanggal', 'Jam Masuk', 'Keterlambatan', 'Jam Pulang', 'Tipe Presensi', 'Jarak Masuk (m)', 'Status', 'Keterangan'];
        foreach ($tableHeaders as $idx => $head) {
            $col = chr(65 + $idx);
            $sheet1->setCellValue($col . '14', $head);
        }

        $sheet1->getStyle('A14:I14')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E06D28']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $rowNum = 15;
        foreach ($presensis as $idx => $row) {
            $statusStr = ucfirst($row->status?->value ?? (string) $row->status);
            $tipeStr = ucfirst(str_replace('_', ' ', $row->tipe_presensi ?? 'kantor'));
            $terlambatStr = $row->menit_terlambat > 0 ? ($row->menit_terlambat . ' mnt') : '-';

            $sheet1->setCellValue('A' . $rowNum, $idx + 1);
            $sheet1->setCellValue('B' . $rowNum, \Carbon\Carbon::parse($row->tanggal)->translatedFormat('d F Y'));
            $sheet1->setCellValue('C' . $rowNum, $row->jam_masuk ? substr($row->jam_masuk, 0, 5) : '-');
            $sheet1->setCellValue('D' . $rowNum, $terlambatStr);
            $sheet1->setCellValue('E' . $rowNum, $row->jam_pulang ? substr($row->jam_pulang, 0, 5) : '-');
            $sheet1->setCellValue('F' . $rowNum, $tipeStr);
            $sheet1->setCellValue('G' . $rowNum, $row->jarak_masuk_m ? round($row->jarak_masuk_m) : '-');
            $sheet1->setCellValue('H' . $rowNum, $statusStr);
            $sheet1->setCellValue('I' . $rowNum, $row->keterangan ?? '-');

            $sheet1->getStyle('A' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle('B' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle('C' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle('D' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle('E' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle('F' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle('G' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet1->getStyle('H' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $rowNum++;
        }

        if ($presensis->isEmpty()) {
            $sheet1->setCellValue('A15', 'Belum ada riwayat presensi tercatat.');
            $sheet1->mergeCells('A15:I15');
            $sheet1->getStyle('A15')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowNum = 16;
        }

        $sheet1->getStyle('A14:I' . ($rowNum - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ]);

        foreach (range('A', 'I') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }

        // ================= SHEET 2: REKAP LOGBOOK =================
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap Logbook');
        $sheet2->setShowGridLines(true);

        $sheet2->setCellValue('A1', 'BADAN PUSAT STATISTIK KOTA SURABAYA');
        $sheet2->setCellValue('A2', 'LAPORAN REKAP LOGBOOK MAHASISWA MAGANG: ' . strtoupper($user->name));
        $sheet2->setCellValue('A3', 'Total Catatan Logbook: ' . $logbooks->count());

        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFE06D28'));
        $sheet2->getStyle('A3')->getFont()->setItalic(true)->setSize(9);

        $logbookHeaders = ['No', 'Tanggal', 'Divisi / Tim', 'Judul Kegiatan', 'Deskripsi Kegiatan', 'Jam Kerja', 'Status Verifikasi', 'Catatan Verifikator', 'Tautan Bukti'];
        foreach ($logbookHeaders as $idx => $head) {
            $col = chr(65 + $idx);
            $sheet2->setCellValue($col . '5', $head);
        }

        $sheet2->getStyle('A5:I5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $rowNum2 = 6;
        foreach ($logbooks as $idx => $lb) {
            $sheet2->setCellValue('A' . $rowNum2, $idx + 1);
            $sheet2->setCellValue('B' . $rowNum2, \Carbon\Carbon::parse($lb->tanggal)->translatedFormat('d F Y'));
            $sheet2->setCellValue('C' . $rowNum2, $lb->tim ?? 'Kegiatan Lainnya');
            $sheet2->setCellValue('D' . $rowNum2, $lb->kegiatan ?? '-');
            $sheet2->setCellValue('E' . $rowNum2, $lb->deskripsi ?? '-');
            $sheet2->setCellValue('F' . $rowNum2, ($lb->jam_mulai ? substr($lb->jam_mulai, 0, 5) : '-') . ' - ' . ($lb->jam_selesai ? substr($lb->jam_selesai, 0, 5) : '-'));
            $sheet2->setCellValue('G' . $rowNum2, ucfirst($lb->status?->value ?? (string) $lb->status));
            $sheet2->setCellValue('H' . $rowNum2, $lb->catatan_verifikator ?? '-');
            $sheet2->setCellValue('I' . $rowNum2, $lb->link_bukti ?? '-');

            $sheet2->getStyle('A' . $rowNum2)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle('B' . $rowNum2)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle('C' . $rowNum2)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle('F' . $rowNum2)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle('G' . $rowNum2)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $rowNum2++;
        }

        if ($logbooks->isEmpty()) {
            $sheet2->setCellValue('A6', 'Belum ada data logbook kegiatan.');
            $sheet2->mergeCells('A6:I6');
            $sheet2->getStyle('A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowNum2 = 7;
        }

        $sheet2->getStyle('A5:I' . ($rowNum2 - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ]);

        foreach (range('A', 'I') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        // Output stream download
        $cleanName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $user->name);
        $filename = "Laporan_Magang_{$cleanName}_" . date('Ymd_His') . ".xlsx";

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Export all active internship students with their attendance recap
     */
    public function exportSemuaMahasiswa($mahasiswas): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Mahasiswa Magang');
        $sheet->setShowGridLines(true);

        // Header Title
        $sheet->setCellValue('A1', 'BADAN PUSAT STATISTIK KOTA SURABAYA');
        $sheet->setCellValue('A2', 'REKAPITULASI MAHASISWA MAGANG & STATISTIK KEHADIRAN');
        $sheet->setCellValue('A3', 'Diekspor pada: ' . now()->translatedFormat('d F Y H:i') . ' WIB');

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFE06D28'));

        $headers = [
            'No', 'Nama Mahasiswa', 'NIM', 'Universitas', 'Program Studi', 'Email', 'No HP', 
            'Periode Mulai', 'Periode Selesai', 'Hadir', 'Hari Terlambat', 'Tanggungan Terlambat (Mnt)', 'Izin/Sakit', 'Alpha', 
            'Total Presensi', 'Persentase Kehadiran', 'Total Logbook'
        ];

        foreach ($headers as $idx => $title) {
            $col = chr(65 + ($idx % 26));
            if ($idx >= 26) {
                $col = chr(64 + intdiv($idx, 26)) . chr(65 + ($idx % 26));
            }
            $sheet->setCellValue($col . '5', $title);
        }

        $lastCol = chr(64 + intdiv(count($headers) - 1, 26)) . chr(65 + ((count($headers) - 1) % 26));
        if (count($headers) <= 26) {
            $lastCol = chr(64 + count($headers));
        }

        $sheet->getStyle('A5:' . $lastCol . '5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $rowNum = 6;
        foreach ($mahasiswas as $idx => $mhs) {
            $profile = $mhs->mahasiswaProfile;
            $magang = $mhs->magang;

            $hadir = $mhs->presensis()->where('status', 'hadir')->count();
            $terlambat = $mhs->presensis()->where('status', 'terlambat')->count();
            $totalMenit = $mhs->totalMenitTerlambat();
            $izin = $mhs->presensis()->where('status', 'izin')->count() + $mhs->perizinans()->where('status', 'approved')->count();
            $alpha = $mhs->presensis()->where('status', 'alpha')->count();
            $total = $mhs->presensis()->count();
            $rate = $total > 0 ? round((($hadir + $terlambat) / $total) * 100, 1) : 0;
            $logbook = $mhs->logbooks()->count();

            $sheet->setCellValue('A' . $rowNum, $idx + 1);
            $sheet->setCellValue('B' . $rowNum, $mhs->name);
            $sheet->setCellValue('C' . $rowNum, $profile->nim ?? '-');
            $sheet->setCellValue('D' . $rowNum, $profile->universitas ?? '-');
            $sheet->setCellValue('E' . $rowNum, $profile->program_studi ?? ($profile->jurusan ?? '-'));
            $sheet->setCellValue('F' . $rowNum, $mhs->email);
            $sheet->setCellValue('G' . $rowNum, $profile->no_hp ?? '-');
            $sheet->setCellValue('H' . $rowNum, $magang ? \Carbon\Carbon::parse($magang->tanggal_mulai)->format('d/m/Y') : '-');
            $sheet->setCellValue('I' . $rowNum, $magang ? \Carbon\Carbon::parse($magang->tanggal_selesai)->format('d/m/Y') : '-');
            $sheet->setCellValue('J' . $rowNum, $hadir);
            $sheet->setCellValue('K' . $rowNum, $terlambat);
            $sheet->setCellValue('L' . $rowNum, $totalMenit);
            $sheet->setCellValue('M' . $rowNum, $izin);
            $sheet->setCellValue('N' . $rowNum, $alpha);
            $sheet->setCellValue('O' . $rowNum, $total);
            $sheet->setCellValue('P' . $rowNum, $rate . '%');
            $sheet->setCellValue('Q' . $rowNum, $logbook);

            $sheet->getStyle('A' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('H' . $rowNum . ':Q' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $rowNum++;
        }

        $sheet->getStyle('A5:Q' . ($rowNum - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ]);

        foreach (range('A', 'Q') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = "Rekap_Mahasiswa_Magang_" . date('Ymd_His') . ".xlsx";
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Export all presensi records to Excel
     */
    public function exportPresensi($presensis, bool $includeLembur = false): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Presensi');
        $sheet->setShowGridLines(true);

        $sheet->setCellValue('A1', 'BADAN PUSAT STATISTIK KOTA SURABAYA');
        $sheet->setCellValue('A2', 'LAPORAN REKAPITULASI PRESENSI MAHASISWA MAGANG');
        $sheet->setCellValue('A3', 'Diekspor pada: ' . now()->translatedFormat('d F Y H:i') . ' WIB');

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFE06D28'));

        $headers = ['No', 'Nama Mahasiswa', 'NIM', 'Universitas', 'Tanggal', 'Jam Masuk', 'Keterlambatan (Mnt)', 'Jam Pulang', 'Tipe Presensi', 'Jarak Masuk (m)', 'Status', 'Keterangan'];
        foreach ($headers as $idx => $title) {
            $col = chr(65 + $idx);
            $sheet->setCellValue($col . '5', $title);
        }

        $sheet->getStyle('A5:L5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $rowNum = 6;
        $userIds = [];
        foreach ($presensis as $idx => $p) {
            if ($p->user_id) {
                $userIds[$p->user_id] = true;
            }
            $sheet->setCellValue('A' . $rowNum, $idx + 1);
            $sheet->setCellValue('B' . $rowNum, $p->user->name ?? '-');
            $sheet->setCellValue('C' . $rowNum, $p->user->mahasiswaProfile->nim ?? '-');
            $sheet->setCellValue('D' . $rowNum, $p->user->mahasiswaProfile->universitas ?? '-');
            $sheet->setCellValue('E' . $rowNum, \Carbon\Carbon::parse($p->tanggal)->translatedFormat('d F Y'));
            $sheet->setCellValue('F' . $rowNum, $p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '-');
            $sheet->setCellValue('G' . $rowNum, $p->menit_terlambat > 0 ? ($p->menit_terlambat . ' mnt') : '-');
            $sheet->setCellValue('H' . $rowNum, $p->jam_pulang ? substr($p->jam_pulang, 0, 5) : '-');
            $sheet->setCellValue('I' . $rowNum, ucfirst(str_replace('_', ' ', $p->tipe_presensi ?? 'kantor')));
            $sheet->setCellValue('J' . $rowNum, $p->jarak_masuk_m ? round($p->jarak_masuk_m) : '-');
            $sheet->setCellValue('K' . $rowNum, ucfirst($p->status?->value ?? (string) $p->status));
            $sheet->setCellValue('L' . $rowNum, $p->keterangan ?? '-');

            $sheet->getStyle('A' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('E' . $rowNum . ':K' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $rowNum++;
        }

        if ($presensis->isEmpty()) {
            $sheet->setCellValue('A6', 'Belum ada data presensi.');
            $sheet->mergeCells('A6:L6');
            $sheet->getStyle('A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowNum = 7;
        }

        $sheet->getStyle('A5:L' . ($rowNum - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ]);

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sertakan Sheet 2: Rekap Lembur bila opsi dipilih
        if ($includeLembur) {
            $sheetLembur = $spreadsheet->createSheet();
            $sheetLembur->setTitle('Rekap Lembur');
            $sheetLembur->setShowGridLines(true);

            $sheetLembur->setCellValue('A1', 'BADAN PUSAT STATISTIK KOTA SURABAYA');
            $sheetLembur->setCellValue('A2', 'LAPORAN REKAPITULASI PRESENSI LEMBUR MAHASISWA MAGANG');
            $sheetLembur->setCellValue('A3', 'Diekspor pada: ' . now()->translatedFormat('d F Y H:i') . ' WIB');

            $sheetLembur->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheetLembur->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFE06D28'));

            $lemburHeaders = ['No', 'Nama Mahasiswa', 'NIM', 'Universitas', 'Tanggal', 'Tim', 'Alasan Lembur', 'Jam Mulai', 'Jam Selesai', 'Durasi (Menit)', 'Tautan Bukti Foto', 'Status'];
            foreach ($lemburHeaders as $idx => $title) {
                $col = chr(65 + $idx);
                $sheetLembur->setCellValue($col . '5', $title);
            }

            $sheetLembur->getStyle('A5:L5')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            $lemburQuery = \App\Models\PresensiLembur::with(['user.mahasiswaProfile']);
            if (!empty($userIds)) {
                $lemburQuery->whereIn('user_id', array_keys($userIds));
            }
            $lemburs = $lemburQuery->orderBy('tanggal', 'desc')->get();

            $rL = 6;
            foreach ($lemburs as $idx => $l) {
                $sheetLembur->setCellValue('A' . $rL, $idx + 1);
                $sheetLembur->setCellValue('B' . $rL, $l->user->name ?? '-');
                $sheetLembur->setCellValue('C' . $rL, $l->user->mahasiswaProfile->nim ?? '-');
                $sheetLembur->setCellValue('D' . $rL, $l->user->mahasiswaProfile->universitas ?? '-');
                $sheetLembur->setCellValue('E' . $rL, \Carbon\Carbon::parse($l->tanggal)->translatedFormat('d F Y'));
                $sheetLembur->setCellValue('F' . $rL, $l->tim ?? '-');
                $sheetLembur->setCellValue('G' . $rL, $l->alasan ?? '-');
                $sheetLembur->setCellValue('H' . $rL, $l->waktu_mulai ? $l->waktu_mulai->format('H:i') : '-');
                $sheetLembur->setCellValue('I' . $rL, $l->waktu_selesai ? $l->waktu_selesai->format('H:i') : '-');
                $sheetLembur->setCellValue('J' . $rL, $l->durasi_menit ?? 0);
                $sheetLembur->setCellValue('K' . $rL, $l->link_bukti_foto ?? '-');
                $sheetLembur->setCellValue('L' . $rL, ucfirst($l->status));

                $sheetLembur->getStyle('A' . $rL)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetLembur->getStyle('E' . $rL . ':F' . $rL)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetLembur->getStyle('H' . $rL . ':J' . $rL)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetLembur->getStyle('L' . $rL)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $rL++;
            }

            if ($lemburs->isEmpty()) {
                $sheetLembur->setCellValue('A6', 'Belum ada data presensi lembur.');
                $sheetLembur->mergeCells('A6:L6');
                $sheetLembur->getStyle('A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $rL = 7;
            }

            $sheetLembur->getStyle('A5:L' . ($rL - 1))->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
            ]);

            foreach (range('A', 'L') as $col) {
                $sheetLembur->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $filename = "Rekap_Presensi_" . ($includeLembur ? "Lengkap_Lembur_" : "") . date('Ymd_His') . ".xlsx";
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Export format khusus rekap kehadiran perorangan sesuai template resmi rekap_kehadiran.xlsx
     */
    public function exportRekapKehadiranCustom(User $user, bool $includeLembur = false, ?string $bulan = null, ?string $tanggal = null): StreamedResponse
    {
        return $this->exportRekapKehadiran($user, $includeLembur, $bulan, $tanggal);
    }

    /**
     * Export Rekap Kehadiran (satu mahasiswa atau semua mahasiswa terdaftar)
     * Format sesuai template resmi rekap_kehadiran.xlsx: satu sheet per mahasiswa.
     */
    public function exportRekapKehadiran(
        mixed $users = null,
        bool $includeLembur = false,
        ?string $bulan = null,
        ?string $tanggal = null,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): StreamedResponse {
        if ($users instanceof User) {
            $userCollection = collect([$users]);
        } elseif ($users instanceof \Illuminate\Support\Collection) {
            $userCollection = $users;
        } elseif (is_array($users)) {
            $userCollection = collect($users);
        } else {
            $userCollection = User::role('mahasiswa')
                ->with(['mahasiswaProfile', 'magang', 'presensis', 'perizinans', 'presensiLemburs'])
                ->orderBy('name', 'asc')
                ->get();
        }

        if ($userCollection->isEmpty()) {
            $userCollection = User::role('mahasiswa')->with(['mahasiswaProfile', 'magang', 'presensis', 'perizinans', 'presensiLemburs'])->get();
        }

        $spreadsheet = new Spreadsheet();
        $sheetIndex = 0;
        $usedSheetNames = [];

        foreach ($userCollection as $u) {
            if ($sheetIndex === 0) {
                $sheet = $spreadsheet->getActiveSheet();
            } else {
                $sheet = $spreadsheet->createSheet();
            }

            // Nama sheet = nama depan mahasiswa (maks 31 karakter, tanpa karakter terlarang Excel)
            $firstName = trim(explode(' ', trim($u->name))[0] ?? 'Mahasiswa');
            $cleanName = preg_replace('/[\\\\\\/\\?\\*\\:\\[\\]]/', '', $firstName);
            $cleanName = mb_substr($cleanName, 0, 31);
            if ($cleanName === '') {
                $cleanName = 'Mahasiswa';
            }

            // Pastikan nama sheet unik dalam workbook
            $finalName = $cleanName;
            $counter = 1;
            while (in_array(strtolower($finalName), $usedSheetNames, true)) {
                $counter++;
                $suffix = " ({$counter})";
                $finalName = mb_substr($cleanName, 0, 31 - strlen($suffix)) . $suffix;
            }
            $usedSheetNames[] = strtolower($finalName);

            $sheet->setTitle($finalName);
            $sheet->setShowGridLines(true);

            $this->buildRekapKehadiranSheet(
                $sheet,
                $u,
                $includeLembur,
                $bulan,
                $tanggal,
                $tanggalMulai,
                $tanggalSelesai
            );

            $sheetIndex++;
        }

        // Jika opsi sertakan lembur aktif, tambahkan sheet terpisah Rekap Lembur di akhir
        if ($includeLembur) {
            $sheetLembur = $spreadsheet->createSheet();
            $sheetLembur->setTitle('Rekap Lembur');
            $sheetLembur->setShowGridLines(true);

            $sheetLembur->setCellValue('A1', 'BADAN PUSAT STATISTIK KOTA SURABAYA');
            $sheetLembur->setCellValue('A2', 'LAPORAN REKAPITULASI PRESENSI LEMBUR MAHASISWA MAGANG');
            $sheetLembur->setCellValue('A3', 'Diekspor pada: ' . now()->translatedFormat('d F Y H:i') . ' WIB');

            $sheetLembur->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheetLembur->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFE06D28'));

            $lemburHeaders = [
                'No', 'Nama Mahasiswa', 'NIM', 'Universitas', 'Tanggal', 'Hari',
                'Tim / Divisi', 'Alasan Lembur', 'Jam Mulai', 'Jam Selesai',
                'Durasi (Menit)', 'Durasi (Jam : Menit)', 'Tautan Bukti Google Drive', 'Status'
            ];

            foreach ($lemburHeaders as $idx => $title) {
                $col = chr(65 + $idx);
                $sheetLembur->setCellValue($col . '5', $title);
            }

            $sheetLembur->getStyle('A5:N5')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            $lemburQuery = \App\Models\PresensiLembur::with(['user.mahasiswaProfile']);
            if ($userCollection->count() === 1) {
                $lemburQuery->where('user_id', $userCollection->first()->id);
            }
            if ($bulan) {
                $lemburQuery->where('tanggal', 'like', "{$bulan}%");
            }
            if ($tanggal) {
                $lemburQuery->whereDate('tanggal', $tanggal);
            }
            $allLemburs = $lemburQuery->orderBy('tanggal', 'desc')->get();

            $daysMap = [
                0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'
            ];

            $rL = 6;
            foreach ($allLemburs as $idx => $l) {
                $tgl = Carbon::parse($l->tanggal);
                $hari = $daysMap[$tgl->dayOfWeek] ?? $tgl->translatedFormat('l');
                $dJam = intdiv($l->durasi_menit ?? 0, 60);
                $dMin = ($l->durasi_menit ?? 0) % 60;
                $durasiStr = $l->durasi_menit > 0 ? "{$dJam} jam {$dMin} menit" : ($l->status === 'berjalan' ? 'Sedang Berjalan' : '-');

                $sheetLembur->setCellValue('A' . $rL, $idx + 1);
                $sheetLembur->setCellValue('B' . $rL, $l->user->name ?? '-');
                $sheetLembur->setCellValue('C' . $rL, $l->user->mahasiswaProfile->nim ?? '-');
                $sheetLembur->setCellValue('D' . $rL, $l->user->mahasiswaProfile->universitas ?? '-');
                $sheetLembur->setCellValue('E' . $rL, $tgl->translatedFormat('d F Y'));
                $sheetLembur->setCellValue('F' . $rL, $hari);
                $sheetLembur->setCellValue('G' . $rL, $l->tim ?? '-');
                $sheetLembur->setCellValue('H' . $rL, $l->alasan ?? '-');
                $sheetLembur->setCellValue('I' . $rL, $l->waktu_mulai ? $l->waktu_mulai->format('H:i') : '-');
                $sheetLembur->setCellValue('J' . $rL, $l->waktu_selesai ? $l->waktu_selesai->format('H:i') : '-');
                $sheetLembur->setCellValue('K' . $rL, $l->durasi_menit ?? 0);
                $sheetLembur->setCellValue('L' . $rL, $durasiStr);
                $sheetLembur->setCellValue('M' . $rL, $l->link_bukti_foto ?? '-');
                $sheetLembur->setCellValue('N' . $rL, ucfirst($l->status));

                $sheetLembur->getStyle('A' . $rL)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetLembur->getStyle('E' . $rL . ':G' . $rL)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetLembur->getStyle('I' . $rL . ':L' . $rL)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheetLembur->getStyle('N' . $rL)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $rL++;
            }

            if ($allLemburs->isEmpty()) {
                $sheetLembur->setCellValue('A6', 'Belum ada data presensi lembur.');
                $sheetLembur->mergeCells('A6:N6');
                $sheetLembur->getStyle('A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $rL = 7;
            }

            $sheetLembur->getStyle('A5:N' . ($rL - 1))->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
            ]);

            foreach (range('A', 'N') as $col) {
                $sheetLembur->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        if ($userCollection->count() === 1) {
            $singleUser = $userCollection->first();
            $cleanFilename = preg_replace('/[^A-Za-z0-9_\\-]/', '_', trim($singleUser->name));
            $filename = "Rekap_Kehadiran_{$cleanFilename}_" . date('Ymd_His') . ".xlsx";
        } else {
            $filename = "Rekap_Kehadiran_Semua_" . date('Ymd_His') . ".xlsx";
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Bangun layout rekap kehadiran untuk satu mahasiswa dalam satu sheet
     * Persis sesuai dengan template referensi rekap_kehadiran.xlsx
     */
    public function buildRekapKehadiranSheet(
        Worksheet $sheet,
        User $user,
        bool $includeLembur = false,
        ?string $bulan = null,
        ?string $tanggal = null,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): void {
        $user->loadMissing(['mahasiswaProfile', 'magang', 'presensis', 'perizinans']);
        $presensiService = app(PresensiService::class);

        $hariIndo = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        // Tentukan periode rekap
        if ($bulan) {
            $startDate = Carbon::parse($bulan . '-01')->startOfMonth();
            $endDate = Carbon::parse($bulan . '-01')->endOfMonth();
        } elseif ($tanggal) {
            $startDate = Carbon::parse($tanggal)->startOfDay();
            $endDate = Carbon::parse($tanggal)->endOfDay();
        } elseif ($tanggalMulai && $tanggalSelesai) {
            $startDate = Carbon::parse($tanggalMulai)->startOfDay();
            $endDate = Carbon::parse($tanggalSelesai)->endOfDay();
        } elseif ($user->magang?->tanggal_mulai && $user->magang?->tanggal_selesai) {
            $startDate = Carbon::parse($user->magang->tanggal_mulai)->startOfDay();
            $endDate = Carbon::parse($user->magang->tanggal_selesai)->endOfDay();
        } else {
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfMonth();
        }

        // Ambil data presensi dalam periode
        $presensis = $user->presensis()
            ->whereBetween('tanggal', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->orderBy('tanggal', 'asc')
            ->orderBy('jam_masuk', 'asc')
            ->get();

        // Ambil data izin disetujui dalam periode
        $approvedLeaves = $user->perizinans()
            ->where('status', 'approved')
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('tanggal_mulai', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                  ->orWhereBetween('tanggal_selesai', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                  ->orWhere(function ($sub) use ($startDate, $endDate) {
                      $sub->where('tanggal_mulai', '<=', $startDate->format('Y-m-d'))
                          ->where('tanggal_selesai', '>=', $endDate->format('Y-m-d'));
                  });
            })
            ->get();

        $approvedLeaveDates = [];
        foreach ($approvedLeaves as $lv) {
            $c = Carbon::parse($lv->tanggal_mulai);
            $cEnd = Carbon::parse($lv->tanggal_selesai);
            while ($c->lte($cEnd)) {
                $approvedLeaveDates[$c->format('Y-m-d')] = true;
                $c->addDay();
            }
        }

        // Hitung Total Hari Kerja dalam periode (Senin-Jumat dikurangi libur nasional)
        $totalHariKerja = 0;
        $cursor = $startDate->copy();
        while ($cursor->lte($endDate)) {
            if (!$cursor->isWeekend() && !$presensiService->isLiburNasional($cursor)) {
                $totalHariKerja++;
            }
            $cursor->addDay();
        }

        // 1. Sel Parameter "Batas masuk" di J1:M1
        $sheet->setCellValue('J1', 'Batas masuk');
        $sheet->mergeCells('J1:L1');
        $sheet->getStyle('J1:L1')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // Nilai batas masuk efektif (07:30:15) dengan format number hh:mm sehingga tampil sebagai 07:30
        $sheet->setCellValue('M1', $presensiService->getBatasEfektifDetik() / 86400);
        $sheet->getStyle('M1')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'numberFormat' => ['formatCode' => 'hh:mm'],
        ]);

        // 2. Header Kolom A:G (Data Presensi)
        $headersAG = ['Nama Mahasiswa', 'Tanggal', 'Hari', 'Jam Datang', 'Jam Pulang', 'Status Datang', 'Status Pulang'];
        foreach ($headersAG as $i => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($col . '1', $h);
        }
        $sheet->getStyle('A1:G1')->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 11, 'bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_BOTTOM],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // 3. Tulis Baris Data Presensi (Kolom A:G)
        $r = 2;
        $lateRecords = [];
        $hadirDates = [];

        foreach ($presensis as $p) {
            $carbonDate = Carbon::parse($p->tanggal);
            $dateStr = $carbonDate->format('Y-m-d');
            $hariName = $hariIndo[$carbonDate->dayOfWeek] ?? $carbonDate->translatedFormat('l');
            $hadirDates[$dateStr] = true;

            $isLeave = ($p->status?->value ?? $p->status) === 'izin' || isset($approvedLeaveDates[$dateStr]);

            if ($p->jam_masuk) {
                $statusDatang = $presensiService->labelStatusMasuk($p->jam_masuk);
                $timeSerialMasuk = $presensiService->timeStringToSeconds($p->jam_masuk) / 86400;
                $sheet->setCellValue('D' . $r, $timeSerialMasuk);
                $sheet->getStyle('D' . $r)->getNumberFormat()->setFormatCode('hh:mm:ss');
            } elseif ($isLeave) {
                $statusDatang = 'Izin';
                $sheet->setCellValue('D' . $r, '-');
            } else {
                $statusDatang = '-';
                $sheet->setCellValue('D' . $r, '-');
            }

            if ($p->jam_pulang) {
                $statusPulang = $presensiService->hitungStatusPulang($p->jam_pulang);
                $timeSerialPulang = $presensiService->timeStringToSeconds($p->jam_pulang) / 86400;
                $sheet->setCellValue('E' . $r, $timeSerialPulang);
                $sheet->getStyle('E' . $r)->getNumberFormat()->setFormatCode('hh:mm:ss');
            } else {
                $statusPulang = '-';
                $sheet->setCellValue('E' . $r, '-');
            }

            if ($statusDatang === 'Terlambat') {
                $lateRecords[] = [
                    'tanggal'    => $carbonDate->translatedFormat('j F Y'),
                    'hari'       => $hariName,
                    'jam_serial' => $timeSerialMasuk,
                ];
            }

            $sheet->setCellValue('A' . $r, $user->name);
            $sheet->setCellValue('B' . $r, \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($carbonDate));
            $sheet->getStyle('B' . $r)->getNumberFormat()->setFormatCode('d mmm yyyy');
            $sheet->setCellValue('C' . $r, $hariName);
            $sheet->setCellValue('F' . $r, $statusDatang);
            $sheet->setCellValue('G' . $r, $statusPulang);

            $sheet->getStyle('A' . $r)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("B{$r}:G{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $r++;
        }

        if ($presensis->isEmpty()) {
            $sheet->setCellValue('A2', '- Belum ada data presensi -');
            $sheet->mergeCells('A2:G2');
            $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $lastRowPresensi = 2;
        } else {
            $lastRowPresensi = $r - 1;
        }

        $sheet->getStyle('A1:G' . $lastRowPresensi)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // 4. Blok Kiri: Tabel Keterlambatan (J2:P4)
        $sheet->setCellValue('J2', 'Tabel Keterlambatan');
        $sheet->mergeCells('J2:P2');
        $sheet->getStyle('J2:P2')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '8DB3E2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        $sheet->setCellValue('J3', 'No');
        $sheet->mergeCells('J3:J4');
        $sheet->setCellValue('K3', 'Tanggal');
        $sheet->mergeCells('K3:K4');
        $sheet->setCellValue('L3', 'Hari');
        $sheet->mergeCells('L3:L4');
        $sheet->setCellValue('M3', 'Jam Datang');
        $sheet->mergeCells('M3:M4');
        $sheet->setCellValue('N3', 'Terlambat');
        $sheet->mergeCells('N3:P3');
        $sheet->setCellValue('N4', 'JAM');
        $sheet->setCellValue('O4', 'MENIT');
        $sheet->setCellValue('P4', 'DETIK');

        $sheet->getStyle('J3:P4')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '8DB3E2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Baris data keterlambatan (Mulai baris 5)
        $lateRow = 5;
        if (!empty($lateRecords)) {
            foreach ($lateRecords as $idx => $lr) {
                $sheet->setCellValue('J' . $lateRow, $idx + 1);
                $sheet->setCellValue('K' . $lateRow, $lr['tanggal']);
                $sheet->setCellValue('L' . $lateRow, $lr['hari']);
                $sheet->setCellValue('M' . $lateRow, $lr['jam_serial']);
                $sheet->getStyle('M' . $lateRow)->getNumberFormat()->setFormatCode('hh:mm:ss');

                // Kolom N, O, P = HOUR, MINUTE, SECOND dari MAX(0; Jam Datang - batas)
                $sheet->setCellValue('N' . $lateRow, "=HOUR(MAX(0,M{$lateRow}-\$M\$1))");
                $sheet->setCellValue('O' . $lateRow, "=MINUTE(MAX(0,M{$lateRow}-\$M\$1))");
                $sheet->setCellValue('P' . $lateRow, "=SECOND(MAX(0,M{$lateRow}-\$M\$1))");

                $sheet->getStyle("J{$lateRow}:P{$lateRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $lateRow++;
            }
            $lateEndRow = $lateRow - 1;
        } else {
            // Sediakan 1 baris kosong bila tidak ada keterlambatan
            $sheet->setCellValue('J5', 1);
            $sheet->setCellValue('K5', '-');
            $sheet->setCellValue('L5', '-');
            $sheet->setCellValue('M5', 0);
            $sheet->getStyle('M5')->getNumberFormat()->setFormatCode('hh:mm:ss');
            $sheet->setCellValue('N5', 0);
            $sheet->setCellValue('O5', 0);
            $sheet->setCellValue('P5', 0);
            $sheet->getStyle('J5:P5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $lateEndRow = 5;
            $lateRow = 6;
        }

        $sheet->getStyle("J5:P{$lateEndRow}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // 5. Baris TOTAL Keterlambatan (J:M di-merge, 2 baris)
        $tot1 = $lateEndRow + 1;
        $tot2 = $tot1 + 1;

        $sheet->setCellValue('J' . $tot1, 'TOTAL');
        $sheet->mergeCells("J{$tot1}:M{$tot2}");
        $sheet->getStyle("J{$tot1}:M{$tot2}")->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '8DB3E2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Baris 1: SUM
        $sheet->setCellValue('N' . $tot1, "=SUM(N5:N{$lateEndRow})");
        $sheet->setCellValue('O' . $tot1, "=SUM(O5:O{$lateEndRow})");
        $sheet->setCellValue('P' . $tot1, "=SUM(P5:P{$lateEndRow})");
        $sheet->getStyle("N{$tot1}:P{$tot1}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '8DB3E2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Baris 2: Normalisasi
        $sheet->setCellValue('N' . $tot2, "=INT((N{$tot1}*3600+O{$tot1}*60+P{$tot1})/3600)");
        $sheet->setCellValue('O' . $tot2, "=INT(MOD(N{$tot1}*3600+O{$tot1}*60+P{$tot1},3600)/60)");
        $sheet->setCellValue('P' . $tot2, "=MOD(N{$tot1}*3600+O{$tot1}*60+P{$tot1},60)");
        $sheet->getStyle("N{$tot2}:P{$tot2}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4A86E8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // 6. Hitung data untuk Tabel 6 "TIDAK ADA DI ABSEN/IZIN"
        $tab6Items = [];
        $cursor = $startDate->copy();
        while ($cursor->lte($endDate)) {
            if (!$cursor->isWeekend()) {
                $dStr = $cursor->format('Y-m-d');
                $isHadir = isset($hadirDates[$dStr]);
                $isIzin = isset($approvedLeaveDates[$dStr]);
                $isHoliday = $presensiService->isLiburNasional($cursor);

                if (!$isHadir && !$isIzin) {
                    $tab6Items[] = [
                        'hari'       => $hariIndo[$cursor->dayOfWeek] ?? $cursor->translatedFormat('l'),
                        'tanggal'    => $cursor->translatedFormat('j F Y'),
                        'is_libur'   => $isHoliday,
                        'keterangan' => $isHoliday ? 'HARI LIBUR' : '',
                    ];
                }
            }
            $cursor->addDay();
        }

        $jumlahHariTidakHadir = count(array_filter($tab6Items, fn($item) => !$item['is_libur']));

        // 7. Hari Tidak Hadir, Jam per Hari, TOTAL JAM
        $ht1 = $tot2 + 3;
        $ht2 = $ht1 + 1;

        $sheet->setCellValue('J' . $ht1, 'Hari Tidak Hadir');
        $sheet->mergeCells("J{$ht1}:K{$ht1}");
        $sheet->setCellValue('L' . $ht1, 'Jam per Hari');
        $sheet->mergeCells("L{$ht1}:M{$ht1}");
        $sheet->setCellValue('N' . $ht1, 'TOTAL JAM');
        $sheet->mergeCells("N{$ht1}:O{$ht1}");

        $sheet->getStyle("J{$ht1}:O{$ht1}")->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '8DB3E2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        $sheet->setCellValue('J' . $ht2, $jumlahHariTidakHadir);
        $sheet->mergeCells("J{$ht2}:K{$ht2}");
        $sheet->setCellValue('L' . $ht2, 7.5);
        $sheet->mergeCells("L{$ht2}:M{$ht2}");
        $sheet->setCellValue('N' . $ht2, "=J{$ht2}*L{$ht2}");
        $sheet->mergeCells("N{$ht2}:O{$ht2}");

        $sheet->getStyle("J{$ht2}:O{$ht2}")->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // 8. TOTAL KEKURANGAN JAM
        $tk1 = $ht2 + 2;
        $tk2 = $tk1 + 1;
        $tk3 = $tk1 + 2;

        $sheet->setCellValue('J' . $tk1, 'TOTAL KEKURANGAN JAM');
        $sheet->mergeCells("J{$tk1}:M{$tk3}");
        $sheet->getStyle("J{$tk1}:M{$tk3}")->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5B8B7']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        $sheet->setCellValue('N' . $tk1, 'JAM');
        $sheet->setCellValue('O' . $tk1, 'MENIT');
        $sheet->setCellValue('P' . $tk1, 'DETIK');
        $sheet->getStyle("N{$tk1}:P{$tk1}")->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5B8B7']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        $sheet->setCellValue('N' . $tk2, "=N{$tot2}+N{$ht2}");
        $sheet->setCellValue('O' . $tk2, "=O{$tot2}");
        $sheet->setCellValue('P' . $tk2, "=P{$tot2}");
        $sheet->getStyle("N{$tk2}:P{$tk3}")->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // 9. PER HARI
        $ph0 = $tk3 + 1;
        $ph1 = $ph0 + 1;
        $ph2 = $ph1 + 1;
        $ph3 = $ph1 + 2;

        $sheet->setCellValue('N' . $ph0, "=N{$tk2}");
        $sheet->setCellValue('O' . $ph0, "=O{$tk2}");
        $sheet->setCellValue('P' . $ph0, "=P{$tk2}");
        $sheet->setCellValue('Q' . $ph0, 60);
        $sheet->setCellValue('R' . $ph0, 'MENIT');
        $sheet->getStyle("N{$ph0}:P{$ph0}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->setCellValue('J' . $ph1, 'PER HARI');
        $sheet->mergeCells("J{$ph1}:M{$ph3}");
        $sheet->getStyle("J{$ph1}:M{$ph3}")->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Formula konversi menit memasukkan menit dan detik: JAM*60 + MENIT + DETIK/60
        $sheet->setCellValue('N' . $ph1, "=N{$ph0}*Q{$ph0}+O{$ph0}+P{$ph0}/60");
        $sheet->setCellValue('O' . $ph1, 450);
        $sheet->setCellValue('P' . $ph1, 'Menit');
        $sheet->getStyle('N' . $ph1)->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle("O{$ph1}:P{$ph1}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('N' . $ph2, "=IF(O{$ph1}>0,N{$ph1}/O{$ph1},0)");
        $sheet->getStyle('N' . $ph2)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Jumlah hari = ROUNDDOWN(hasil bagi, 0), bukan angka manual
        $sheet->setCellValue('N' . $ph3, "=ROUNDDOWN(N{$ph2},0)");
        $sheet->setCellValue('O' . $ph3, 'HARI');
        $sheet->getStyle("N{$ph3}:O{$ph3}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF0000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->getStyle("N{$ph1}:P{$ph3}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // 10. Tabel TIDAK ADA DI ABSEN/IZIN
        $tab6TitleRow = $ph3 + 2;
        $tab6HdrRow = $tab6TitleRow + 1;

        $sheet->setCellValue('J' . $tab6TitleRow, 'TIDAK ADA DI ABSEN/IZIN');
        $sheet->getStyle('J' . $tab6TitleRow)->getFont()->setBold(true);

        $sheet->setCellValue('J' . $tab6HdrRow, 'No');
        $sheet->setCellValue('K' . $tab6HdrRow, 'Hari');
        $sheet->setCellValue('L' . $tab6HdrRow, 'Tanggal');
        $sheet->getStyle("J{$tab6HdrRow}:L{$tab6HdrRow}")->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        $curTab6 = $tab6HdrRow + 1;
        if (!empty($tab6Items)) {
            foreach ($tab6Items as $idx => $tItem) {
                $sheet->setCellValue('J' . $curTab6, $idx + 1);
                $sheet->setCellValue('K' . $curTab6, $tItem['hari']);
                $sheet->setCellValue('L' . $curTab6, $tItem['tanggal']);
                if ($tItem['is_libur']) {
                    $sheet->setCellValue('M' . $curTab6, 'HARI LIBUR');
                }
                $sheet->getStyle("J{$curTab6}:L{$curTab6}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $curTab6++;
            }
            $tab6End = $curTab6 - 1;
        } else {
            $sheet->setCellValue('J' . $curTab6, '-');
            $sheet->setCellValue('K' . $curTab6, '-');
            $sheet->setCellValue('L' . $curTab6, '-');
            $sheet->getStyle("J{$curTab6}:L{$curTab6}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $tab6End = $curTab6;
        }

        $sheet->getStyle("J{$tab6HdrRow}:L{$tab6End}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // 11. Blok Kanan S:Z - REKAP PRESENSI (S2:Z9)
        $sheet->setCellValue('S2', 'REKAP PRESENSI');
        $sheet->mergeCells('S2:Z2');
        $sheet->getStyle('S2:Z2')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FBE4D5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // V3 Total Hari Kerja (dihitung di PHP, beri cell comment)
        $sheet->setCellValue('S3', 'Total Hari Kerja');
        $sheet->mergeCells('S3:U3');
        $sheet->setCellValue('V3', $totalHariKerja);
        $sheet->getComment('V3')->getText()->createTextRun('Total hari kerja efektif (Senin-Jumat dikurangi libur nasional) dalam periode.');

        // V4 Jumlah Presensi = COUNTIF "Tepat Waktu" + COUNTIF "Terlambat"
        $sheet->setCellValue('T4', 'Jumlah Presensi');
        $sheet->setCellValue('V4', "=COUNTIF(F2:F{$lastRowPresensi},\"Tepat Waktu\")+COUNTIF(F2:F{$lastRowPresensi},\"Terlambat\")");
        $sheet->setCellValue('W4', 'presensi');

        // V5 Jumlah Ketidakhadiran
        $sheet->setCellValue('T5', 'Jumlah Ketidakhadiran/Tanpa Keterangan');
        $sheet->setCellValue('V5', $jumlahHariTidakHadir);
        $sheet->setCellValue('W5', 'hari');

        // V6 dan X6 = JAM dan HARI dari blok kiri
        $sheet->setCellValue('T6', 'Jumlah Kekurangan Jam Kerja');
        $sheet->setCellValue('V6', "=N{$tk2}");
        $sheet->setCellValue('W6', 'JAM');
        $sheet->setCellValue('X6', "=N{$ph3}");
        $sheet->setCellValue('Y6', 'HARI');
        $sheet->getStyle('V6:Y6')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF0000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // V7 Datang Terlambat
        $sheet->setCellValue('U7', 'Datang Terlambat');
        $sheet->setCellValue('V7', "=COUNTIF(F2:F{$lastRowPresensi},\"Terlambat\")");

        // V8 Tidak Absen Pagi
        $sheet->setCellValue('U8', 'Tidak Absen Pagi');
        $sheet->setCellValue('V8', "=COUNTIFS(D2:D{$lastRowPresensi},\"-\",E2:E{$lastRowPresensi},\"<>-\",E2:E{$lastRowPresensi},\"<>\")");

        // V9 Tidak Absen Sore
        $sheet->setCellValue('U9', 'Tidak Absen Sore');
        $sheet->setCellValue('V9', "=COUNTIFS(E2:E{$lastRowPresensi},\"-\",D2:D{$lastRowPresensi},\"<>-\",D2:D{$lastRowPresensi},\"<>\")");

        $sheet->getStyle('V3:V9')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('W4:W5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('S2:Z9')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // 12. Blok Kanan S:Z - PENILAIAN (S10:Z21)
        $sheet->setCellValue('S10', 'PENILAIAN');
        $sheet->mergeCells('S10:Z10');
        $sheet->getStyle('S10:Z10')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FBE4D5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Baris 11
        $sheet->setCellValue('S11', 'Hari Kerja');
        $sheet->mergeCells('S11:T11');
        $sheet->setCellValue('U11', 'Hari Hadir');
        $sheet->setCellValue('V11', 'Terlambat');
        $sheet->setCellValue('W11', 'Tanpa Keterangan');
        $sheet->setCellValue('X11', 'Nilai Awal');
        $sheet->setCellValue('Y11', 'Penyesuaian');
        $sheet->setCellValue('Z11', 'Nilai Akhir');
        $sheet->getStyle('S11:Z11')->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Baris 12
        $sheet->setCellValue('S12', '=V3');
        $sheet->mergeCells('S12:T12');
        $sheet->setCellValue('U12', '=V4');
        $sheet->setCellValue('V12', '=V7');
        $sheet->setCellValue('W12', '=V5');
        $sheet->setCellValue('X12', '=IF(S12>0,U12/S12*35,0)');
        $sheet->setCellValue('Y12', '=IF(V12<=4,V12*1,IF(V12<=10,10,20))');
        $sheet->setCellValue('Z12', '=X12-Y12');
        $sheet->getStyle('S12:Z12')->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Baris 13
        $sheet->setCellValue('S13', 'TOTAL PENILAIAN');
        $sheet->mergeCells('S13:Z13');
        $sheet->getStyle('S13:Z13')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FBE4D5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Baris 14: Bobot kategori
        $sheet->setCellValue('S14', "PRESENSI\n35%");
        $sheet->mergeCells('S14:S15');
        $sheet->setCellValue('T14', "PERILAKU\n35%");
        $sheet->mergeCells('T14:U14');
        $sheet->setCellValue('V14', "HASIL KERJA KETUA TIM\n15%");
        $sheet->mergeCells('V14:W14');
        $sheet->setCellValue('X14', "HASIL KERJA HUMAS\n5%");
        $sheet->mergeCells('X14:Y14');
        $sheet->setCellValue('Z14', "NILAI PRESENTASI\n10%");
        $sheet->mergeCells('Z14:Z15');
        $sheet->getStyle('S14:Z15')->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Baris 15: Sub-header
        $sheet->setCellValue('T15', 'NILAI');
        $sheet->setCellValue('U15', 'NILAI MAX');
        $sheet->setCellValue('V15', 'NILAI');
        $sheet->setCellValue('W15', 'NILAI MAX');
        $sheet->setCellValue('X15', 'NILAI');
        $sheet->setCellValue('Y15', 'NILAI MAX');
        $sheet->getStyle('T15:Y15')->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Baris 16: Input manual kosong berwarna kuning
        $sheet->setCellValue('S16', '=Z12');
        $sheet->mergeCells('S16:S18');
        $sheet->getStyle('S16:S18')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F6B26B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // T16, V16, X16, Z16 kuning manual
        $sheet->getStyle('T16')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFF00');
        $sheet->setCellValue('U16', 25);
        $sheet->getStyle('V16')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFF00');
        $sheet->setCellValue('W16', 25);
        $sheet->getStyle('X16')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFF00');
        $sheet->setCellValue('Y16', 25);
        $sheet->mergeCells('Z16:Z17');
        $sheet->getStyle('Z16:Z17')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFF00');
        $sheet->getStyle('T16:Z16')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Baris 17: Persentase (dibungkus IF agar tidak muncul #DIV/0!)
        $sheet->setCellValue('T17', '=IF(U16>0,T16/U16*100,0)');
        $sheet->mergeCells('T17:U17');
        $sheet->setCellValue('V17', '=IF(W16>0,V16/W16*100,0)');
        $sheet->mergeCells('V17:W17');
        $sheet->setCellValue('X17', '=IF(Y16>0,X16/Y16*100,0)');
        $sheet->mergeCells('X17:Y17');
        $sheet->getStyle('T17:Y17')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Baris 18: Bobot kalkulasi
        $sheet->setCellValue('T18', '=T17*35/100');
        $sheet->mergeCells('T18:U18');
        $sheet->setCellValue('V18', '=V17*15/100');
        $sheet->mergeCells('V18:W18');
        $sheet->setCellValue('X18', '=X17*5/100');
        $sheet->mergeCells('X18:Y18');
        $sheet->setCellValue('Z18', '=IF(Z16<>"",Z16,0)');
        $sheet->getStyle('T18:Z18')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F6B26B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->getStyle('S16:Z18')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Baris 20-21: TOTAL NILAI
        $sheet->setCellValue('U20', 'TOTAL NILAI');
        $sheet->mergeCells('U20:V21');
        $sheet->setCellValue('W20', '=S16+T18+V18+X18+Z18');
        $sheet->mergeCells('W20:W21');
        $sheet->getStyle('U20:W21')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 12],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'B45F06']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // 13. Blok Kanan S:Z - REKAP LEMBUR DAN KONVERSI (S23:Z32) & Tabel Presensi Lembur (S34+)
        $rasioKonversi = $presensiService->getLemburRasioKonversi();
        $minSesi = $presensiService->getLemburMinSesi();

        // Ambil data presensi lembur user dalam periode
        $userLemburs = $user->presensiLemburs()
            ->whereDate('tanggal', '>=', $startDate->format('Y-m-d'))
            ->whereDate('tanggal', '<=', $endDate->format('Y-m-d'))
            ->orderBy('tanggal', 'asc')
            ->orderBy('waktu_mulai', 'asc')
            ->get();

        $tabLemburStart = 36;
        $tabLemburEnd = $userLemburs->isEmpty() ? 36 : (35 + $userLemburs->count());

        // A. Judul "REKAP LEMBUR DAN KONVERSI" (S23:Z23 di-merge)
        $sheet->setCellValue('S23', 'REKAP LEMBUR DAN KONVERSI');
        $sheet->mergeCells('S23:Z23');
        $sheet->getStyle('S23:Z23')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FBE4D5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Baris 24: Jumlah Sesi Lembur (dihitung)
        $sheet->setCellValue('T24', 'Jumlah Sesi Lembur (dihitung)');
        $sheet->mergeCells('T24:U24');
        $sheet->setCellValue('V24', "=COUNTIF(Z{$tabLemburStart}:Z{$tabLemburEnd},\"Dihitung\")");
        $sheet->setCellValue('W24', 'sesi');

        // Baris 25: Total Durasi Lembur
        $sheet->setCellValue('T25', 'Total Durasi Lembur');
        $sheet->mergeCells('T25:U25');
        $sheet->setCellValue('V25', "=SUMIF(Z{$tabLemburStart}:Z{$tabLemburEnd},\"Dihitung\",Y{$tabLemburStart}:Y{$tabLemburEnd})");
        $sheet->setCellValue('W25', 'menit');
        $sheet->setCellValue('X25', '=IF(V25>0,V25/60,0)');
        $sheet->setCellValue('Y25', 'jam');

        // Baris 26: Rasio Konversi
        $sheet->setCellValue('T26', 'Rasio Konversi');
        $sheet->mergeCells('T26:U26');
        $sheet->setCellValue('V26', $rasioKonversi);

        // Baris 27: Minimal Sesi Lembur
        $sheet->setCellValue('T27', 'Minimal Sesi Lembur');
        $sheet->mergeCells('T27:U27');
        $sheet->setCellValue('V27', $minSesi);
        $sheet->setCellValue('W27', 'sesi');

        // Baris 28: Jam Lembur Terkonversi
        $sheet->setCellValue('T28', 'Jam Lembur Terkonversi');
        $sheet->mergeCells('T28:U28');
        $sheet->setCellValue('V28', '=IF(V24>=V27,(V25/60)*V26,0)');
        $sheet->setCellValue('W28', 'jam');

        // Baris 29: Kekurangan Sebelum Konversi
        $sheet->setCellValue('T29', 'Kekurangan Sebelum Konversi');
        $sheet->mergeCells('T29:U29');
        $sheet->setCellValue('V29', "=N{$tk2}+O{$tk2}/60+P{$tk2}/3600");
        $sheet->setCellValue('W29', 'jam');

        // Baris 30: Dikompensasi Lembur
        $sheet->setCellValue('T30', 'Dikompensasi Lembur');
        $sheet->mergeCells('T30:U30');
        $sheet->setCellValue('V30', '=MIN(V28,V29)');
        $sheet->setCellValue('W30', 'jam');

        // Baris 31: Kekurangan Setelah Konversi
        $sheet->setCellValue('T31', 'Kekurangan Setelah Konversi');
        $sheet->mergeCells('T31:U31');
        $sheet->setCellValue('V31', '=MAX(0,V29-V30)');
        $sheet->setCellValue('W31', 'jam');
        $sheet->setCellValue('X31', "=ROUNDDOWN(IF(L{$ht2}>0,V31/L{$ht2},0),0)");
        $sheet->setCellValue('Y31', 'hari');

        // Baris 32: Sisa Lembur Tidak Terpakai
        $sheet->setCellValue('T32', 'Sisa Lembur Tidak Terpakai');
        $sheet->mergeCells('T32:U32');
        $sheet->setCellValue('V32', '=MAX(0,V28-V30)');
        $sheet->setCellValue('W32', 'jam');

        // Format angka desimal jam 0.00
        $sheet->getStyle('X25')->getNumberFormat()->setFormatCode('0.00');
        $sheet->getStyle('V28')->getNumberFormat()->setFormatCode('0.00');
        $sheet->getStyle('V29')->getNumberFormat()->setFormatCode('0.00');
        $sheet->getStyle('V30')->getNumberFormat()->setFormatCode('0.00');
        $sheet->getStyle('V31')->getNumberFormat()->setFormatCode('0.00');
        $sheet->getStyle('X31')->getNumberFormat()->setFormatCode('0');
        $sheet->getStyle('V32')->getNumberFormat()->setFormatCode('0.00');

        $sheet->getStyle('T24:T32')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('V24:Z32')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('S23:Z32')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // B. "Tabel Presensi Lembur" di bawahnya (mulai baris 34)
        $sheet->setCellValue('S34', 'Tabel Presensi Lembur');
        $sheet->mergeCells('S34:Z34');
        $sheet->getStyle('S34:Z34')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FBE4D5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        $lemburTableHeaders = ['No', 'Tanggal', 'Hari', 'Tim', 'Mulai', 'Selesai', 'Durasi (menit)', 'Keterangan'];
        foreach ($lemburTableHeaders as $idx => $th) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(19 + $idx); // S is 19
            $sheet->setCellValue($col . '35', $th);
        }
        $sheet->getStyle('S35:Z35')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FBE4D5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        if ($userLemburs->isNotEmpty()) {
            $rLembur = 36;
            foreach ($userLemburs as $idx => $l) {
                $tgl = Carbon::parse($l->tanggal);
                $tglStr = $tgl->translatedFormat('j F Y');
                $hariName = $hariIndo[$tgl->dayOfWeek] ?? $tgl->translatedFormat('l');

                $statusVal = is_object($l->status) && isset($l->status->value) ? $l->status->value : (string) $l->status;
                $isSelesai = ($statusVal === 'selesai') && !empty($l->waktu_selesai);
                $hasBukti = !empty(trim((string) $l->link_bukti_foto));

                if ($isSelesai && $hasBukti) {
                    $keterangan = 'Dihitung';
                    $durasi = (int) $l->durasi_menit;
                    if ($durasi <= 0 && $l->waktu_mulai && $l->waktu_selesai) {
                        $durasi = Carbon::parse($l->waktu_mulai)->diffInMinutes(Carbon::parse($l->waktu_selesai));
                    }
                } elseif (!$isSelesai) {
                    $keterangan = 'Belum selesai';
                    $durasi = 0;
                } else {
                    $keterangan = 'Tanpa bukti';
                    $durasi = (int) $l->durasi_menit;
                    if ($durasi <= 0 && $l->waktu_mulai && $l->waktu_selesai) {
                        $durasi = Carbon::parse($l->waktu_mulai)->diffInMinutes(Carbon::parse($l->waktu_selesai));
                    }
                }

                $sheet->setCellValue('S' . $rLembur, $idx + 1);
                $sheet->setCellValue('T' . $rLembur, $tglStr);
                $sheet->setCellValue('U' . $rLembur, $hariName);
                $sheet->setCellValue('V' . $rLembur, $l->tim ?? '-');
                $sheet->setCellValue('W' . $rLembur, $l->waktu_mulai ? $l->waktu_mulai->format('H:i') : '-');
                $sheet->setCellValue('X' . $rLembur, $l->waktu_selesai ? $l->waktu_selesai->format('H:i') : '-');
                $sheet->setCellValue('Y' . $rLembur, $durasi);
                $sheet->setCellValue('Z' . $rLembur, $keterangan);

                $sheet->getStyle("S{$rLembur}:Z{$rLembur}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $rLembur++;
            }
        } else {
            // Sediakan 1 baris kosong bila tidak ada data lembur
            $sheet->setCellValue('S36', 1);
            $sheet->setCellValue('T36', '-');
            $sheet->setCellValue('U36', '-');
            $sheet->setCellValue('V36', '-');
            $sheet->setCellValue('W36', '-');
            $sheet->setCellValue('X36', '-');
            $sheet->setCellValue('Y36', 0);
            $sheet->setCellValue('Z36', '-');
            $sheet->getStyle('S36:Z36')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getStyle("S35:Z{$tabLemburEnd}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Set lebar kolom yang proporsional
        $colWidths = [
            'A' => 20, 'B' => 15, 'C' => 12, 'D' => 14, 'E' => 14, 'F' => 15, 'G' => 15,
            'H' => 4,  'I' => 4,
            'J' => 8,  'K' => 18, 'L' => 16, 'M' => 14, 'N' => 10, 'O' => 10, 'P' => 10,
            'Q' => 8,  'R' => 10,
            'S' => 8,  'T' => 20, 'U' => 14, 'V' => 14, 'W' => 12, 'X' => 12, 'Y' => 16, 'Z' => 16,
        ];
        foreach ($colWidths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
    }

    /**
     * Export all presensi lembur records to Excel
     */
    public function exportPresensiLembur($lemburs): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Presensi Lembur');
        $sheet->setShowGridLines(true);

        $sheet->setCellValue('A1', 'BADAN PUSAT STATISTIK KOTA SURABAYA');
        $sheet->setCellValue('A2', 'LAPORAN REKAPITULASI PRESENSI LEMBUR MAHASISWA MAGANG');
        $sheet->setCellValue('A3', 'Diekspor pada: ' . now()->translatedFormat('d F Y H:i') . ' WIB');

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFE06D28'));

        $headers = [
            'No', 'Nama Mahasiswa', 'NIM', 'Universitas', 'Tanggal', 'Hari', 
            'Tim / Divisi', 'Alasan Lembur', 'Jam Mulai', 'Jam Selesai', 
            'Durasi (Menit)', 'Durasi (Jam : Menit)', 'Tautan Bukti Google Drive', 'Status'
        ];

        foreach ($headers as $idx => $title) {
            $col = chr(65 + $idx);
            $sheet->setCellValue($col . '5', $title);
        }

        $sheet->getStyle('A5:N5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $daysMap = [
            'Sunday'    => 'Minggu',
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
        ];

        $rowNum = 6;
        foreach ($lemburs as $idx => $l) {
            $tgl = \Carbon\Carbon::parse($l->tanggal);
            $hari = $daysMap[$tgl->englishDayOfWeek] ?? $tgl->translatedFormat('l');
            $dJam = intdiv($l->durasi_menit ?? 0, 60);
            $dMin = ($l->durasi_menit ?? 0) % 60;
            $durasiStr = $l->durasi_menit > 0 ? "{$dJam} jam {$dMin} menit" : ($l->status === 'berjalan' ? 'Sedang Berjalan' : '-');

            $sheet->setCellValue('A' . $rowNum, $idx + 1);
            $sheet->setCellValue('B' . $rowNum, $l->user->name ?? '-');
            $sheet->setCellValue('C' . $rowNum, $l->user->mahasiswaProfile->nim ?? '-');
            $sheet->setCellValue('D' . $rowNum, $l->user->mahasiswaProfile->universitas ?? '-');
            $sheet->setCellValue('E' . $rowNum, $tgl->translatedFormat('d F Y'));
            $sheet->setCellValue('F' . $rowNum, $hari);
            $sheet->setCellValue('G' . $rowNum, $l->tim ?? '-');
            $sheet->setCellValue('H' . $rowNum, $l->alasan ?? '-');
            $sheet->setCellValue('I' . $rowNum, $l->waktu_mulai ? $l->waktu_mulai->format('H:i') : '-');
            $sheet->setCellValue('J' . $rowNum, $l->waktu_selesai ? $l->waktu_selesai->format('H:i') : '-');
            $sheet->setCellValue('K' . $rowNum, $l->durasi_menit ?? 0);
            $sheet->setCellValue('L' . $rowNum, $durasiStr);
            $sheet->setCellValue('M' . $rowNum, $l->link_bukti_foto ?? '-');
            $sheet->setCellValue('N' . $rowNum, ucfirst($l->status));

            $sheet->getStyle('A' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('E' . $rowNum . ':G' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('I' . $rowNum . ':L' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('N' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $rowNum++;
        }

        if ($lemburs->isEmpty()) {
            $sheet->setCellValue('A6', 'Belum ada data presensi lembur.');
            $sheet->mergeCells('A6:N6');
            $sheet->getStyle('A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowNum = 7;
        }

        $sheet->getStyle('A5:N' . ($rowNum - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ]);

        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = "Rekap_Presensi_Lembur_" . date('Ymd_His') . ".xlsx";
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Export all logbook records to Excel
     */
    public function exportLogbook($logbooks): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Logbook');
        $sheet->setShowGridLines(true);

        $sheet->setCellValue('A1', 'BADAN PUSAT STATISTIK KOTA SURABAYA');
        $sheet->setCellValue('A2', 'LAPORAN REKAPITULASI LOGBOOK MAHASISWA MAGANG');
        $sheet->setCellValue('A3', 'Diekspor pada: ' . now()->translatedFormat('d F Y H:i') . ' WIB');

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFE06D28'));

        $headers = ['No', 'Nama Mahasiswa', 'NIM', 'Universitas', 'Tanggal', 'Divisi/Tim', 'Kegiatan', 'Deskripsi', 'Jam Kerja', 'Status Verifikasi', 'Catatan Verifikator'];
        foreach ($headers as $idx => $title) {
            $col = chr(65 + $idx);
            $sheet->setCellValue($col . '5', $title);
        }

        $sheet->getStyle('A5:K5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $rowNum = 6;
        foreach ($logbooks as $idx => $lb) {
            $sheet->setCellValue('A' . $rowNum, $idx + 1);
            $sheet->setCellValue('B' . $rowNum, $lb->user->name ?? '-');
            $sheet->setCellValue('C' . $rowNum, $lb->user->mahasiswaProfile->nim ?? '-');
            $sheet->setCellValue('D' . $rowNum, $lb->user->mahasiswaProfile->universitas ?? '-');
            $sheet->setCellValue('E' . $rowNum, \Carbon\Carbon::parse($lb->tanggal)->translatedFormat('d F Y'));
            $sheet->setCellValue('F' . $rowNum, $lb->tim ?? 'Kegiatan Lainnya');
            $sheet->setCellValue('G' . $rowNum, $lb->kegiatan ?? '-');
            $sheet->setCellValue('H' . $rowNum, $lb->deskripsi ?? '-');
            $sheet->setCellValue('I' . $rowNum, ($lb->jam_mulai ? substr($lb->jam_mulai, 0, 5) : '-') . ' - ' . ($lb->jam_selesai ? substr($lb->jam_selesai, 0, 5) : '-'));
            $sheet->setCellValue('J' . $rowNum, ucfirst($lb->status?->value ?? (string) $lb->status));
            $sheet->setCellValue('K' . $rowNum, $lb->catatan_verifikator ?? '-');

            $sheet->getStyle('A' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('E' . $rowNum . ':F' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('I' . $rowNum . ':J' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $rowNum++;
        }

        if ($logbooks->isEmpty()) {
            $sheet->setCellValue('A6', 'Belum ada data logbook.');
            $sheet->mergeCells('A6:K6');
            $sheet->getStyle('A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowNum = 7;
        }

        $sheet->getStyle('A5:K' . ($rowNum - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ]);

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = "Rekap_Logbook_" . date('Ymd_His') . ".xlsx";
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
