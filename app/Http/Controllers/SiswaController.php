<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Siswa;
use App\Support\Akses;
use App\Support\Statistik;
use Illuminate\Http\Request;

class SiswaController extends Controller
{
    public function index(Request $request)
    {
        $kelasList = Akses::kelas();
        $kelasId = $request->integer('kelas') ?: null;
        $q = trim((string) $request->query('q', ''));

        $query = Siswa::with('kelas')
            ->whereIn('id_kelas', $kelasList->pluck('id_kelas')->all() ?: [0])
            ->when($kelasId, fn ($x) => $x->where('id_kelas', $kelasId))
            ->when($q !== '', fn ($x) => $x->where(function ($w) use ($q) {
                $w->where('nama', 'like', "%{$q}%")->orWhere('nis', 'like', "%{$q}%");
            }))
            ->orderBy('id_kelas')->orderBy('nama');

        $siswa = $query->paginate(15)->withQueryString();

        // Persentase kehadiran semester aktif untuk siswa pada halaman ini
        $ta = Statistik::tahunAjaranAktif();
        $kehadiran = collect();
        if ($ta && $siswa->count()) {
            $kehadiran = Akses::absensiBase()
                ->whereIn('absensi_pembelajaran.id_siswa', $siswa->pluck('id_siswa'))
                ->whereBetween('absensi_pembelajaran.tanggal', [$ta->tanggal_mulai->toDateString(), $ta->tanggal_selesai->toDateString()])
                ->selectRaw("absensi_pembelajaran.id_siswa as sid, count(*) as total,
                    SUM(CASE WHEN absensi_pembelajaran.status='hadir' THEN 1 ELSE 0 END) as hadir")
                ->groupBy('absensi_pembelajaran.id_siswa')
                ->get()
                ->keyBy('sid');
        }

        return view('siswa.index', compact('siswa', 'kelasList', 'kelasId', 'q', 'kehadiran'));
    }
}
