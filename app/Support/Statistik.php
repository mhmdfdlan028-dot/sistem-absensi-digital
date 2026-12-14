<?php

namespace App\Support;

use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class Statistik
{
    public const STATUS = ['hadir', 'izin', 'sakit', 'alpa', 'dispen'];

    /**
     * Ringkasan kehadiran HARIAN per siswa (bukan per mata pelajaran).
     * Jika seorang siswa punya beberapa catatan di hari itu, dipakai status
     * "terberat": sakit > izin > alpa > dispen > hadir.
     */
    public static function harian(Carbon|string $tanggal): array
    {
        $tgl = $tanggal instanceof Carbon ? $tanggal->toDateString() : $tanggal;

        $rows = Akses::absensiBase()
            ->whereDate('absensi_pembelajaran.tanggal', $tgl)
            ->get(['absensi_pembelajaran.id_siswa', 'absensi_pembelajaran.status']);

        $prioritas = ['sakit' => 5, 'izin' => 4, 'alpa' => 3, 'dispen' => 2, 'hadir' => 1];
        $hasil = array_fill_keys(self::STATUS, 0);

        foreach ($rows->groupBy('id_siswa') as $catatan) {
            $terpilih = $catatan->pluck('status')->sortByDesc(fn ($s) => $prioritas[$s] ?? 0)->first();
            if (isset($hasil[$terpilih])) {
                $hasil[$terpilih]++;
            }
        }
        $hasil['total'] = array_sum($hasil);

        return $hasil;
    }

    public static function persen(int|float $bagian, int|float $total): float
    {
        return $total > 0 ? round($bagian / $total * 100, 1) : 0.0;
    }

    public static function tahunAjaranAktif(): ?TahunAjaran
    {
        return TahunAjaran::where('is_aktif', true)->first()
            ?? TahunAjaran::orderByDesc('tanggal_mulai')->first();
    }

    /**
     * Rekap per siswa untuk satu kelas pada rentang semester.
     *
     * @return array{rows: Collection, total: array, perTanggal: Collection}
     */
    public static function rekapKelas(int $kelasId, TahunAjaran $ta, ?int $mapelId = null, ?int $batasGuruId = null, ?string $mulai = null, ?string $selesai = null): array
    {
        $siswa = \App\Models\Siswa::where('id_kelas', $kelasId)->orderBy('nama')->get();

        $tglMulai = $mulai ?? $ta->tanggal_mulai->toDateString();
        $tglSelesai = $selesai ?? $ta->tanggal_selesai->toDateString();

        $q = \App\Models\Absensi::query()
            ->join('jadwal_pelajaran as j', 'j.id_jadwal', '=', 'absensi_pembelajaran.id_jadwal')
            ->where('j.id_kelas', $kelasId)
            ->whereBetween('absensi_pembelajaran.tanggal', [$tglMulai, $tglSelesai]);

        if ($mapelId) {
            $q->where('j.id_mapel', $mapelId);
        }
        if ($batasGuruId) {
            $q->where('j.id_guru', $batasGuruId);
        }

        $catatan = $q->get([
            'absensi_pembelajaran.id_siswa',
            'absensi_pembelajaran.status',
            'absensi_pembelajaran.tanggal',
            'absensi_pembelajaran.keterlambatan',
        ])->groupBy('id_siswa');

        $total = array_fill_keys(self::STATUS, 0);
        $total['terlambat'] = 0;

        $rows = $siswa->map(function ($s) use ($catatan, &$total) {
            $c = $catatan->get($s->id_siswa, collect());
            $r = ['siswa' => $s];
            foreach (self::STATUS as $st) {
                $r[$st] = $c->where('status', $st)->count();
                $total[$st] += $r[$st];
            }
            $r['terlambat'] = $c->where('keterlambatan', '>', 0)->count();
            $total['terlambat'] += $r['terlambat'];
            $r['total'] = $c->count();
            $r['persen'] = self::persen($r['hadir'], $r['total']);

            return $r;
        });

        $total['semua'] = array_sum(array_intersect_key($total, array_flip(self::STATUS)));

        $perTanggal = $catatan->flatten(1)
            ->groupBy(fn ($a) => $a->tanggal->toDateString())
            ->map(fn ($g) => self::persen($g->where('status', 'hadir')->count(), $g->count()))
            ->sortKeys();

        return ['rows' => $rows, 'total' => $total, 'perTanggal' => $perTanggal];
    }
}
