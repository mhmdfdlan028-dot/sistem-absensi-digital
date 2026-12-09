<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\JadwalPelajaran;
use App\Support\Akses;
use Carbon\Carbon;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    public function index(Request $request)
    {
        $hariList = array_slice(config('absensi.hari'), 0, 6, true); // Senin - Sabtu
        $hariIni = Akses::namaHari(Carbon::today());
        $hari = $request->query('hari', in_array($hariIni, $hariList) ? $hariIni : 'Senin');
        abort_unless(in_array($hari, $hariList), 404);

        $jadwal = JadwalPelajaran::with(['mapel', 'kelas'])
            ->where('id_guru', Akses::guruId())
            ->where('hari', $hari)
            ->orderBy('jam_mulai')
            ->get();

        // Tanggal pertemuan = hari tsb pada minggu berjalan
        $nomorHari = array_search($hari, $hariList);
        $tanggal = Carbon::today()->startOfWeek()->addDays($nomorHari - 1);

        $sudahAbsen = Absensi::whereIn('id_jadwal', $jadwal->pluck('id_jadwal'))
            ->whereDate('tanggal', $tanggal->toDateString())
            ->selectRaw('id_jadwal, count(*) as jumlah')
            ->groupBy('id_jadwal')
            ->pluck('jumlah', 'id_jadwal');

        return view('jadwal.index', compact('hariList', 'hari', 'hariIni', 'jadwal', 'tanggal', 'sudahAbsen'));
    }

    public function show(JadwalPelajaran $jadwal)
    {
        abort_unless((int) $jadwal->id_guru === (int) Akses::guruId(), 403);
        $jadwal->load(['mapel', 'kelas.siswa']);

        $riwayat = Absensi::where('id_jadwal', $jadwal->id_jadwal)
            ->selectRaw("tanggal,
                SUM(CASE WHEN status='hadir' THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN status='izin' THEN 1 ELSE 0 END) as izin,
                SUM(CASE WHEN status='sakit' THEN 1 ELSE 0 END) as sakit,
                SUM(CASE WHEN status='alpa' THEN 1 ELSE 0 END) as alpa,
                SUM(CASE WHEN status='dispen' THEN 1 ELSE 0 END) as dispen")
            ->groupBy('tanggal')
            ->orderByDesc('tanggal')
            ->limit(8)
            ->get();

        return view('jadwal.show', compact('jadwal', 'riwayat'));
    }
}
