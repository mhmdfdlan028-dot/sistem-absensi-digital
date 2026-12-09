<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class RekapExcel
{
    /** Tulis rekap absensi ke file .xlsx ($tujuan boleh 'php://output'). */
    public static function tulis(array $d, string $tujuan): void
    {
        $book = new Spreadsheet();
        $s = $book->getActiveSheet();
        $s->setTitle('Rekap Absensi');

        $s->setCellValue('A1', 'REKAP ABSENSI PEMBELAJARAN');
        $s->setCellValue('A2', 'SMP Islam Miftahul Huda Megamendung - Bogor');
        $s->setCellValue('A3', 'Kelas: '.$d['kelas']->nama_kelas.'   |   Semester '.$d['semester'].'   |   Tahun Ajaran '.$d['tahunAjaran']
            .($d['mapel'] ? '   |   Mapel: '.$d['mapel']->nama_mapel : ''));
        foreach (['A1:K1', 'A2:K2', 'A3:K3'] as $r) {
            $s->mergeCells($r);
        }
        $s->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $s->getStyle('A2')->getFont()->setBold(true);

        $head = ['No', 'NIS', 'Nama Siswa', 'Hadir', 'Izin', 'Sakit', 'Alpa', 'Dispen', 'Terlambat', 'Total Pertemuan', '% Hadir'];
        $baris = 5;
        foreach ($head as $i => $h) {
            $s->setCellValue([$i + 1, $baris], $h);
        }
        $s->getStyle('A5:K5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '12306B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $no = 1;
        foreach ($d['rekap']['rows'] as $r) {
            $baris++;
            $s->setCellValueExplicit([2, $baris], $r['siswa']->nis, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $s->setCellValue([1, $baris], $no++);
            $s->setCellValue([3, $baris], $r['siswa']->nama);
            $s->setCellValue([4, $baris], $r['hadir']);
            $s->setCellValue([5, $baris], $r['izin']);
            $s->setCellValue([6, $baris], $r['sakit']);
            $s->setCellValue([7, $baris], $r['alpa']);
            $s->setCellValue([8, $baris], $r['dispen']);
            $s->setCellValue([9, $baris], $r['terlambat']);
            $s->setCellValue([10, $baris], $r['total']);
            $s->setCellValue([11, $baris], $r['persen'] / 100);
            $s->getStyle([11, $baris])->getNumberFormat()->setFormatCode('0.0%');
        }

        $t = $d['rekap']['total'];
        $baris++;
        $s->setCellValue([3, $baris], 'TOTAL');
        $s->setCellValue([4, $baris], $t['hadir']);
        $s->setCellValue([5, $baris], $t['izin']);
        $s->setCellValue([6, $baris], $t['sakit']);
        $s->setCellValue([7, $baris], $t['alpa']);
        $s->setCellValue([8, $baris], $t['dispen']);
        $s->setCellValue([9, $baris], $t['terlambat']);
        $s->setCellValue([10, $baris], $t['semua']);
        $s->setCellValue([11, $baris], $t['semua'] > 0 ? $t['hadir'] / $t['semua'] : 0);
        $s->getStyle([11, $baris])->getNumberFormat()->setFormatCode('0.0%');
        $s->getStyle("A{$baris}:K{$baris}")->getFont()->setBold(true);

        $s->getStyle("A5:K{$baris}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        foreach (range('A', 'K') as $kol) {
            $s->getColumnDimension($kol)->setAutoSize(true);
        }
        $s->getStyle("D6:K{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        (new Xlsx($book))->save($tujuan);
        $book->disconnectWorksheets();
    }
}
