<?php

namespace App\Services;

use App\Models\User;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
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
        $user->load(['mahasiswaProfile', 'magang', 'presensis', 'presensiLemburs', 'perizinans']);

        $daysMap = [
            'Sunday'    => 'Minggu',
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
        ];

        // Query presensis
        $presensiQuery = $user->presensis()->orderBy('tanggal', 'asc');
        if ($bulan) {
            $presensiQuery->where('tanggal', 'like', "{$bulan}%");
        }
        if ($tanggal) {
            $presensiQuery->whereDate('tanggal', $tanggal);
        }
        $presensis = $presensiQuery->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Nama sheet sesuai nama mahasiswa (max 31 karakter Excel limit)
        $cleanSheetName = substr(preg_replace('/[\\*\\?\\:\\/\\\\\\[\\]]/', '', $user->name), 0, 31);
        $sheet->setTitle($cleanSheetName ?: 'Rekap Kehadiran');
        $sheet->setShowGridLines(true);

        // ==========================================
        // 1. TABEL UTAMA PRESENSI (KOLOM A - G)
        // ==========================================
        $sheet->setCellValue('A1', 'Nama Mahasiswa');
        $sheet->setCellValue('B1', 'Tanggal');
        $sheet->setCellValue('C1', 'Hari');
        $sheet->setCellValue('D1', 'Jam Datang');
        $sheet->setCellValue('E1', 'Jam Pulang');
        $sheet->setCellValue('F1', 'Status Datang');
        $sheet->setCellValue('G1', 'Status Pulang');

        $sheet->getStyle('A1:G1')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']]],
        ]);

        $r = 2;
        $lateRecords = [];
        $tidakHadirCount = 0;
        $tidakAbsenSoreCount = 0;

        foreach ($presensis as $p) {
            $carbonDate = \Carbon\Carbon::parse($p->tanggal);
            $hariName = $daysMap[$carbonDate->englishDayOfWeek] ?? $carbonDate->translatedFormat('l');
            
            $isLate = ($p->menit_terlambat > 0) || ($p->status?->value ?? (string) $p->status) === 'terlambat';
            $statusDatang = $isLate ? 'Terlambat' : 'Tepat Waktu';
            $statusPulang = $p->jam_pulang ? 'Tepat Waktu' : '-';

            if (!$p->jam_pulang) {
                $tidakAbsenSoreCount++;
            }

            if ($isLate) {
                $lateRecords[] = [
                    'tanggal'      => $carbonDate->translatedFormat('d F Y'),
                    'hari'         => $hariName,
                    'jam_masuk'    => $p->jam_masuk ? substr($p->jam_masuk, 0, 8) : '-',
                    'menit'        => (int) $p->menit_terlambat,
                ];
            }

            $sheet->setCellValue('A' . $r, $user->name);
            $sheet->setCellValue('B' . $r, $carbonDate->format('d/m/Y'));
            $sheet->setCellValue('C' . $r, $hariName);
            $sheet->setCellValue('D' . $r, $p->jam_masuk ? substr($p->jam_masuk, 0, 8) : '-');
            $sheet->setCellValue('E' . $r, $p->jam_pulang ? substr($p->jam_pulang, 0, 8) : '-');
            $sheet->setCellValue('F' . $r, $statusDatang);
            $sheet->setCellValue('G' . $r, $statusPulang);

            $sheet->getStyle('A' . $r)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle('B' . $r . ':G' . $r)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $r++;
        }

        if ($presensis->isEmpty()) {
            $sheet->setCellValue('A2', '- Belum ada data presensi -');
            $sheet->mergeCells('A2:G2');
            $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $r = 3;
        }

        $sheet->getStyle('A1:G' . ($r - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
        ]);

        // ==========================================
        // 2. TABEL KETERLAMBATAN (KOLOM J - P)
        // ==========================================
        $sheet->setCellValue('J2', 'Tabel Keterlambatan');
        $sheet->mergeCells('J2:P2');
        $sheet->getStyle('J2:P2')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 13],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '8DB3E2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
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
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 10],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        $lateStartRow = 5;
        $currLateRow = $lateStartRow;
        $totalLateMinutes = 0;

        foreach ($lateRecords as $idx => $lr) {
            $jamL = intdiv($lr['menit'], 60);
            $menitL = $lr['menit'] % 60;
            $totalLateMinutes += $lr['menit'];

            $sheet->setCellValue('J' . $currLateRow, $idx + 1);
            $sheet->setCellValue('K' . $currLateRow, $lr['tanggal']);
            $sheet->setCellValue('L' . $currLateRow, $lr['hari']);
            $sheet->setCellValue('M' . $currLateRow, $lr['jam_masuk']);
            $sheet->setCellValue('N' . $currLateRow, $jamL);
            $sheet->setCellValue('O' . $currLateRow, $menitL);
            $sheet->setCellValue('P' . $currLateRow, 0);

            $sheet->getStyle('J' . $currLateRow . ':P' . $currLateRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $currLateRow++;
        }

        if (empty($lateRecords)) {
            $sheet->setCellValue('J5', 'Tidak ada catatan keterlambatan');
            $sheet->mergeCells('J5:P5');
            $sheet->getStyle('J5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('J5')->getFont()->setItalic(true);
            $currLateRow = 6;
        }

        $sheet->getStyle('J3:P' . ($currLateRow - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Total Keterlambatan Baris
        $totHour = intdiv($totalLateMinutes, 60);
        $totMin = $totalLateMinutes % 60;

        $sheet->setCellValue('J10', 'TOTAL');
        $sheet->mergeCells('J10:M10');
        $sheet->setCellValue('N10', $totHour);
        $sheet->setCellValue('O10', $totMin);
        $sheet->setCellValue('P10', 0);
        $sheet->getStyle('J10:P10')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '8DB3E2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        $sheet->setCellValue('N11', $totHour);
        $sheet->setCellValue('O11', $totMin);
        $sheet->setCellValue('P11', 0);
        $sheet->getStyle('N11:P11')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Hari Tidak Hadir (Row 14)
        $totalAlpha = $user->presensis()->where('status', 'alpha')->count();
        $totalIzin = $user->presensis()->where('status', 'izin')->count() + $user->perizinans()->where('status', 'approved')->count();
        $totalTidakHadir = $totalAlpha + $totalIzin;

        $sheet->setCellValue('J14', 'Hari Tidak Hadir');
        $sheet->setCellValue('L14', 'Jam per Hari');
        $sheet->setCellValue('N14', 'TOTAL JAM');
        $sheet->getStyle('J14:P14')->getFont()->setBold(true);

        $sheet->setCellValue('J15', $totalTidakHadir);
        $sheet->setCellValue('L15', 7.5);
        $sheet->setCellValue('N15', $totalTidakHadir * 7.5);
        $sheet->getStyle('J15:P15')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // TOTAL KEKURANGAN JAM (Row 17-18)
        $sheet->setCellValue('J17', 'TOTAL KEKURANGAN JAM');
        $sheet->setCellValue('N17', 'JAM');
        $sheet->setCellValue('O17', 'MENIT');
        $sheet->setCellValue('P17', 'DETIK');
        $sheet->getStyle('J17:P17')->getFont()->setBold(true);

        $totalKekuranganJam = round($totHour + ($totalTidakHadir * 7.5), 1);
        $sheet->setCellValue('N18', $totalKekuranganJam);
        $sheet->setCellValue('O18', $totMin);
        $sheet->setCellValue('P18', 0);
        $sheet->getStyle('N18:P18')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Hitungan Per Hari
        $sheet->setCellValue('J21', 'PER HARI');
        $sheet->setCellValue('O21', 450);
        $sheet->setCellValue('P21', 'Menit');
        $sheet->setCellValue('N23', $totalTidakHadir);
        $sheet->setCellValue('O23', 'HARI');

        // TIDAK ADA DI ABSEN/IZIN (Row 25-30)
        $sheet->setCellValue('J25', 'TIDAK ADA DI ABSEN / IZIN');
        $sheet->getStyle('J25')->getFont()->setBold(true);
        $sheet->setCellValue('J26', 'No');
        $sheet->setCellValue('K26', 'Hari');
        $sheet->setCellValue('L26', 'Tanggal');
        $sheet->getStyle('J26:L26')->getFont()->setBold(true);
        $sheet->getStyle('J26:L26')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $izinList = $user->perizinans()->where('status', 'approved')->get();
        $rIzin = 27;
        foreach ($izinList as $idxI => $iz) {
            $tglIzin = \Carbon\Carbon::parse($iz->tanggal_mulai);
            $sheet->setCellValue('J' . $rIzin, $idxI + 1);
            $sheet->setCellValue('K' . $rIzin, $daysMap[$tglIzin->englishDayOfWeek] ?? $tglIzin->translatedFormat('l'));
            $sheet->setCellValue('L' . $rIzin, $tglIzin->translatedFormat('d F Y'));
            $sheet->getStyle('J' . $rIzin . ':L' . $rIzin)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rIzin++;
        }

        // ==========================================
        // 3. REKAP PRESENSI & PENILAIAN (KOLOM S - Z)
        // ==========================================
        $sheet->setCellValue('S2', 'REKAP PRESENSI');
        $sheet->mergeCells('S2:Z2');
        $sheet->getStyle('S2:Z2')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FBE4D5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        $totalPresensi = $presensis->count();
        $totalHadir = $user->presensis()->where('status', 'hadir')->count();
        $totalTerlambatCount = count($lateRecords);
        $totalHariKerja = max($totalPresensi, 1);

        $sheet->setCellValue('S3', 'Total Hari Kerja');
        $sheet->setCellValue('V3', $totalHariKerja);

        $sheet->setCellValue('T4', 'Jumlah Presensi');
        $sheet->setCellValue('V4', $totalHadir + $totalTerlambatCount);
        $sheet->setCellValue('W4', 'presensi');

        $sheet->setCellValue('T5', 'Jumlah Ketidakhadiran/Tanpa Keterangan');
        $sheet->setCellValue('V5', $totalTidakHadir);
        $sheet->setCellValue('W5', 'hari');

        $sheet->setCellValue('T6', 'Jumlah Kekurangan Jam Kerja');
        $sheet->setCellValue('V6', $totalKekuranganJam);
        $sheet->setCellValue('W6', 'JAM');
        $sheet->setCellValue('X6', $totalTidakHadir);
        $sheet->setCellValue('Y6', 'HARI');

        $sheet->setCellValue('U7', 'Datang Terlambat');
        $sheet->setCellValue('V7', $totalTerlambatCount);

        $sheet->setCellValue('U8', 'Tidak Absen Pagi');
        $sheet->setCellValue('V8', 0);

        $sheet->setCellValue('U9', 'Tidak Absen Sore');
        $sheet->setCellValue('V9', $tidakAbsenSoreCount);

        $sheet->getStyle('S3:Y9')->getFont()->setSize(10);
        $sheet->getStyle('V3:V9')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // PENILAIAN (Row 10-12)
        $sheet->setCellValue('S10', 'PENILAIAN');
        $sheet->mergeCells('S10:Z10');
        $sheet->getStyle('S10:Z10')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FBE4D5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        $sheet->setCellValue('S11', 'Hari Kerja');
        $sheet->setCellValue('U11', 'Hari Hadir');
        $sheet->setCellValue('V11', 'Terlambat');
        $sheet->setCellValue('W11', 'Tanpa Keterangan');
        $sheet->setCellValue('X11', 'Nilai Awal');
        $sheet->setCellValue('Y11', 'Penyesuaian');
        $sheet->setCellValue('Z11', 'Nilai Akhir');
        $sheet->getStyle('S11:Z11')->getFont()->setBold(true)->setSize(9);
        $sheet->getStyle('S11:Z11')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $hariHadir = $totalHadir + $totalTerlambatCount;
        $nilaiAwal = $totalHariKerja > 0 ? round(($hariHadir / $totalHariKerja) * 35, 1) : 0;
        $penyesuaian = $totalTerlambatCount <= 4 ? ($totalTerlambatCount * 1) : ($totalTerlambatCount <= 10 ? 10 : 20);
        $nilaiAkhir = max(0, $nilaiAwal - $penyesuaian);

        $sheet->setCellValue('S12', $totalHariKerja);
        $sheet->setCellValue('U12', $hariHadir);
        $sheet->setCellValue('V12', $totalTerlambatCount);
        $sheet->setCellValue('W12', $totalTidakHadir);
        $sheet->setCellValue('X12', $nilaiAwal);
        $sheet->setCellValue('Y12', $penyesuaian);
        $sheet->setCellValue('Z12', $nilaiAkhir);
        $sheet->getStyle('S12:Z12')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // TOTAL PENILAIAN (Row 13-20)
        $sheet->setCellValue('S13', 'TOTAL PENILAIAN');
        $sheet->mergeCells('S13:Z13');
        $sheet->getStyle('S13:Z13')->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FBE4D5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        $sheet->setCellValue('S14', "PRESENSI\n35%");
        $sheet->setCellValue('T14', "PERILAKU\n35%");
        $sheet->setCellValue('V14', "HASIL KERJA KETUA TIM\n15%");
        $sheet->setCellValue('X14', "HASIL KERJA HUMAS\n5%");
        $sheet->setCellValue('Z14', "NILAI PRESENTASI\n10%");
        $sheet->getStyle('S14:Z14')->getFont()->setBold(true)->setSize(8);
        $sheet->getStyle('S14:Z14')->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('T15', 'NILAI');
        $sheet->setCellValue('U15', 'NILAI MAX');
        $sheet->setCellValue('V15', 'NILAI');
        $sheet->setCellValue('W15', 'NILAI MAX');
        $sheet->setCellValue('X15', 'NILAI');
        $sheet->setCellValue('Y15', 'NILAI MAX');
        $sheet->getStyle('T15:Y15')->getFont()->setSize(8);
        $sheet->getStyle('T15:Y15')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $nilaiRangkumanProfile = $user->mahasiswaProfile?->nilai_rangkuman;
        $sheet->setCellValue('S16', $nilaiAkhir);
        $sheet->setCellValue('T16', 22);
        $sheet->setCellValue('U16', 25);
        $sheet->setCellValue('V16', 22);
        $sheet->setCellValue('W16', 25);
        $sheet->setCellValue('X16', 22);
        $sheet->setCellValue('Y16', 25);
        $sheet->setCellValue('Z16', 10);
        $sheet->getStyle('S16:Z16')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('U20', 'TOTAL NILAI');
        $sheet->getStyle('U20')->getFont()->setBold(true);
        $totalSkorAkhir = $nilaiRangkumanProfile ?: round($nilaiAkhir + 28 + 13 + 4 + 10, 1);
        $sheet->setCellValue('W20', $totalSkorAkhir);
        $sheet->getStyle('W20')->getFont()->setBold(true)->setSize(12);

        // Jika termasuk lembur: tambahkan info ringkas lembur pada sheet 1 & Sheet 2 khusus
        $lemburs = $user->presensiLemburs()->orderBy('tanggal', 'desc')->get();
        if ($includeLembur) {
            $totalDurasiLemburMenit = (int) $lemburs->where('status', 'selesai')->sum('durasi_menit');
            $jamLembur = intdiv($totalDurasiLemburMenit, 60);
            $menitLembur = $totalDurasiLemburMenit % 60;

            $sheet->setCellValue('S22', 'REKAP LEMBUR');
            $sheet->mergeCells('S22:Z22');
            $sheet->getStyle('S22:Z22')->applyFromArray([
                'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
            ]);

            $sheet->setCellValue('S23', 'Total Sesi Lembur');
            $sheet->setCellValue('V23', $lemburs->count());
            $sheet->setCellValue('S24', 'Total Durasi Lembur');
            $sheet->setCellValue('V24', $jamLembur);
            $sheet->setCellValue('W24', 'JAM');
            $sheet->setCellValue('X24', $menitLembur);
            $sheet->setCellValue('Y24', 'MENIT');
            $sheet->getStyle('S23:Y24')->getFont()->setSize(9);

            // ================= SHEET 2: REKAP LEMBUR =================
            $sheet2 = $spreadsheet->createSheet();
            $sheet2->setTitle('Rekap Lembur');
            $sheet2->setShowGridLines(true);

            $sheet2->setCellValue('A1', 'BADAN PUSAT STATISTIK KOTA SURABAYA');
            $sheet2->setCellValue('A2', 'LAPORAN REKAPITULASI PRESENSI LEMBUR: ' . strtoupper($user->name));
            $sheet2->setCellValue('A3', 'Diekspor pada: ' . now()->translatedFormat('d F Y H:i') . ' WIB');

            $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheet2->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFE06D28'));

            $lemburTableHeaders = ['No', 'Tanggal', 'Hari', 'Tim / Divisi', 'Alasan Lembur', 'Jam Mulai', 'Jam Selesai', 'Durasi (Menit)', 'Durasi (Format)', 'Tautan Bukti Google Drive', 'Status'];
            foreach ($lemburTableHeaders as $idx => $th) {
                $col = chr(65 + $idx);
                $sheet2->setCellValue($col . '5', $th);
            }

            $sheet2->getStyle('A5:K5')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            $rL = 6;
            foreach ($lemburs as $idx => $lb) {
                $tglL = \Carbon\Carbon::parse($lb->tanggal);
                $dJam = intdiv($lb->durasi_menit ?? 0, 60);
                $dMin = ($lb->durasi_menit ?? 0) % 60;
                $durasiFmt = $lb->durasi_menit > 0 ? "{$dJam}j {$dMin}m" : ($lb->status === 'berjalan' ? 'Aktif' : '-');

                $sheet2->setCellValue('A' . $rL, $idx + 1);
                $sheet2->setCellValue('B' . $rL, $tglL->translatedFormat('d F Y'));
                $sheet2->setCellValue('C' . $rL, $daysMap[$tglL->englishDayOfWeek] ?? $tglL->translatedFormat('l'));
                $sheet2->setCellValue('D' . $rL, $lb->tim ?? '-');
                $sheet2->setCellValue('E' . $rL, $lb->alasan ?? '-');
                $sheet2->setCellValue('F' . $rL, $lb->waktu_mulai ? $lb->waktu_mulai->format('H:i') : '-');
                $sheet2->setCellValue('G' . $rL, $lb->waktu_selesai ? $lb->waktu_selesai->format('H:i') : '-');
                $sheet2->setCellValue('H' . $rL, $lb->durasi_menit ?? 0);
                $sheet2->setCellValue('I' . $rL, $durasiFmt);
                $sheet2->setCellValue('J' . $rL, $lb->link_bukti_foto ?? '-');
                $sheet2->setCellValue('K' . $rL, ucfirst($lb->status));

                $sheet2->getStyle('A' . $rL)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet2->getStyle('B' . $rL . ':C' . $rL)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet2->getStyle('F' . $rL . ':I' . $rL)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet2->getStyle('K' . $rL)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $rL++;
            }

            if ($lemburs->isEmpty()) {
                $sheet2->setCellValue('A6', 'Belum ada data riwayat presensi lembur.');
                $sheet2->mergeCells('A6:K6');
                $sheet2->getStyle('A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $rL = 7;
            }

            $sheet2->getStyle('A5:K' . ($rL - 1))->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
            ]);

            foreach (range('A', 'K') as $c) {
                $sheet2->getColumnDimension($c)->setAutoSize(true);
            }
        }

        // Autosize columns
        foreach (range('A', 'G') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }
        foreach (range('J', 'P') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }
        foreach (range('S', 'Z') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        $cleanFilename = preg_replace('/[^A-Za-z0-9_\-]/', '_', $user->name);
        $filename = "Rekap_Kehadiran_{$cleanFilename}_" . ($includeLembur ? "Lembur_" : "") . date('Ymd_His') . ".xlsx";
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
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
