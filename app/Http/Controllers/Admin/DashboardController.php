<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Support\Akses;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Ambil tahun ajaran yang sedang aktif
        $tahunAktif = TahunAjaran::where('is_aktif', true)->first();

        // Gunakan tanggal dari filter jika ada, jika tidak pakai tanggal hari ini
        $tanggal = $request->filled('tanggal')
            ? Carbon::parse($request->query('tanggal'))
            : Carbon::today();
        // Konversi tanggal menjadi nama hari (Senin, Selasa, dst.)
        $hari = Akses::namaHari($tanggal);

        // Ambil jadwal pada hari tersebut beserta jumlah absensi yang sudah masuk pada tanggal terpilih
        $jadwalHariIni = JadwalPelajaran::query()
            ->with(['kelas', 'mapel', 'guru'])
            ->withCount([
                'absensi as absensi_hari_ini_count' => fn ($q) => $q->whereDate('tanggal', $tanggal->toDateString()),
            ])
            ->where('hari', $hari)
            ->orderBy('jam_mulai')
            ->get();

        // Hitung ringkasan jadwal yang sudah diisi dan yang belum diisi absensinya
        $sudahDiisi = $jadwalHariIni->where('absensi_hari_ini_count', '>', 0)->count();
        $belumDiisi = $jadwalHariIni->where('absensi_hari_ini_count', 0)->count();

        return view('admin.dashboard', [
            'jumlahGuru' => Guru::count(),
            'jumlahKelas' => Kelas::count(),
            'jumlahSiswa' => Siswa::count(),
            'jumlahMapel' => MataPelajaran::count(),
            'tahunAktif' => $tahunAktif,
            'kelasTanpaWali' => Kelas::whereNull('id_wali_guru')->orderBy('nama_kelas')->get(),
            'kelasTanpaJadwal' => Kelas::doesntHave('jadwal')->orderBy('nama_kelas')->get(),
            'guruTanpaJadwal' => Guru::doesntHave('jadwal')->orderBy('nama')->get(),
            'kelasTanpaSiswa' => Kelas::doesntHave('siswa')->orderBy('nama_kelas')->get(),
            'tanggal' => $tanggal,
            'hari' => $hari,
            'jadwalHariIni' => $jadwalHariIni,
            'sudahDiisi' => $sudahDiisi,
            'belumDiisi' => $belumDiisi,
        ]);
    }
}
