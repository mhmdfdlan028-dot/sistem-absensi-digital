<?php

namespace App\Http\Controllers;

use App\Models\JadwalPelajaran;
use App\Models\Siswa;
use App\Support\Akses;
use App\Support\Statistik;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $hariIni = Carbon::today();

        // Tanggal terakhir yang punya data absensi (<= hari ini)
        $tanggalStat = Akses::absensiBase()
            ->whereDate('absensi_pembelajaran.tanggal', '<=', $hariIni->toDateString())
            ->max('absensi_pembelajaran.tanggal');
        $tanggalStat = $tanggalStat ? Carbon::parse($tanggalStat) : null;

        $harian = $tanggalStat ? Statistik::harian($tanggalStat) : array_fill_keys([...Statistik::STATUS, 'total'], 0);
        $totalSiswa = Siswa::whereIn('id_kelas', Akses::kelasIds() ?: [0])->count();

        // Grafik: 7 hari terakhir yang punya data
        $tanggalGrafik = Akses::absensiBase()
            ->whereDate('absensi_pembelajaran.tanggal', '<=', $hariIni->toDateString())
            ->distinct()
            ->orderByDesc('absensi_pembelajaran.tanggal')
            ->limit(7)
            ->pluck('absensi_pembelajaran.tanggal')
            ->map(fn ($t) => Carbon::parse($t))
            ->sort()
            ->values();

        $grafik = ['label' => [], 'hadir' => [], 'izin' => [], 'sakit' => []];
        foreach ($tanggalGrafik as $t) {
            $h = Statistik::harian($t);
            $grafik['label'][] = $t->translatedFormat('D');
            $grafik['hadir'][] = $h['hadir'];
            $grafik['izin'][] = $h['izin'];
            $grafik['sakit'][] = $h['sakit'];
        }

        // Jadwal hari ini (atau hari belajar berikutnya jika hari ini libur)
        $jadwal = collect();
        $labelJadwal = 'Jadwal Hari Ini';
        if (! Akses::tamu() && Akses::guruId()) {
            $tgl = $hariIni->copy();
            for ($i = 0; $i < 7; $i++) {
                $jadwal = JadwalPelajaran::with(['mapel', 'kelas'])
                    ->where('id_guru', Akses::guruId())
                    ->where('hari', Akses::namaHari($tgl))
                    ->orderBy('jam_mulai')
                    ->get();
                if ($jadwal->isNotEmpty()) {
                    break;
                }
                $tgl->addDay();
            }
            if ($jadwal->isNotEmpty() && ! $tgl->isSameDay($hariIni)) {
                $labelJadwal = 'Jadwal '.Akses::namaHari($tgl);
            }
        }

        return view('dashboard.index', [
            'hariIni' => $hariIni,
            'tanggalStat' => $tanggalStat,
            'harian' => $harian,
            'totalSiswa' => $totalSiswa,
            'grafik' => $grafik,
            'jadwal' => $jadwal,
            'labelJadwal' => $labelJadwal,
            'perluValidasi' => Akses::jumlahPerluValidasi(),
        ]);
    }
}
