<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\JadwalPelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/** Riwayat absensi contoh untuk 4 minggu terakhir (maksimal sejak awal semester aktif). */
class AbsensiSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(77);

        $ta = TahunAjaran::where('is_aktif', true)->first();
        $today = Carbon::today();
        $mulai = $today->copy()->subDays(27);
        if ($ta && $mulai->lt($ta->tanggal_mulai)) {
            $mulai = $ta->tanggal_mulai->copy();
        }

        $namaHari = config('absensi.hari');
        $jadwalPerHariKelas = JadwalPelajaran::with('kelas.waliKelas.user')->orderBy('jam_mulai')->get()
            ->groupBy(fn ($j) => $j->hari.'|'.$j->id_kelas);
        $siswaPerKelas = Siswa::all()->groupBy('id_kelas');

        $ketIzin = ['Surat orang tua', 'Keperluan keluarga', 'Acara keluarga'];
        $ketSakit = ['Demam', 'Flu dan batuk', 'Sakit perut', 'Surat dokter'];
        $ketDispen = ['Mengikuti lomba', 'Kegiatan OSIS', 'Mewakili sekolah'];

        $baris = [];
        $sekarang = now()->toDateTimeString();

        for ($tgl = $mulai->copy(); $tgl->lte($today); $tgl->addDay()) {
            if ($tgl->dayOfWeekIso > 5) {
                continue; // libur Sabtu-Minggu
            }
            $hari = $namaHari[$tgl->dayOfWeekIso];
            $lamaHari = $tgl->diffInDays($today);

            foreach ($siswaPerKelas as $idKelas => $daftarSiswa) {
                $jadwalHariIni = $jadwalPerHariKelas->get($hari.'|'.$idKelas, collect());
                if ($jadwalHariIni->isEmpty()) {
                    continue;
                }
                $wali = optional(optional($jadwalHariIni->first()->kelas->waliKelas)->user);
                $idWaliUser = $wali->id_user ?? null;

                foreach ($daftarSiswa as $s) {
                    // status "harian" siswa: umumnya hadir
                    $r = mt_rand(1, 1000);
                    $harian = $r <= 910 ? 'hadir' : ($r <= 940 ? 'izin' : ($r <= 980 ? 'sakit' : ($r <= 995 ? 'alpa' : 'dispen')));
                    $ket = match ($harian) {
                        'izin' => $ketIzin[array_rand($ketIzin)],
                        'sakit' => $ketSakit[array_rand($ketSakit)],
                        'dispen' => $ketDispen[array_rand($ketDispen)],
                        default => null,
                    };

                    foreach ($jadwalHariIni as $j) {
                        $status = $harian;
                        $keterangan = $ket;
                        if ($harian === 'hadir' && mt_rand(1, 1000) <= 12) { // sesekali bolos satu mapel
                            $status = 'alpa';
                            $keterangan = null;
                        }

                        $mulaiPel = Carbon::parse($tgl->toDateString().' '.$j->jam_mulai);
                        $telat = $status === 'hadir' && mt_rand(1, 100) <= 4;
                        $menit = $telat ? mt_rand(12, 25) : mt_rand(1, 8);
                        $jamAbsen = $mulaiPel->copy()->addMinutes($menit);

                        // Data lebih dari seminggu lalu sudah divalidasi wali kelas, yang terbaru belum
                        $validasi = $status !== 'hadir' && $lamaHari > 7 && $idWaliUser;

                        $baris[] = [
                            'id_jadwal' => $j->id_jadwal,
                            'id_siswa' => $s->id_siswa,
                            'tanggal' => $tgl->toDateString(),
                            'status' => $status,
                            'jam_absen' => $jamAbsen->format('H:i:s'),
                            'keterlambatan' => $telat ? $menit : 0,
                            'keterangan' => $keterangan,
                            'validator' => $validasi ? $idWaliUser : null,
                            'waktu_validasi' => $validasi ? $tgl->copy()->addDay()->setTime(10, 0)->toDateTimeString() : null,
                            'created_at' => $sekarang,
                            'updated_at' => $sekarang,
                        ];
                    }
                }
            }
        }

        foreach (array_chunk($baris, 500) as $potong) {
            Absensi::insert($potong);
        }
    }
}
