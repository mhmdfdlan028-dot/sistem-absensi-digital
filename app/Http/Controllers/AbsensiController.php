<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\JadwalPelajaran;
use App\Models\Siswa;
use App\Support\Akses;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AbsensiController extends Controller
{
    /** Halaman absensi: pilih kelas + mapel + tanggal, lalu isi / edit status siswa. */
    public function index(Request $request)
    {
        $guruId = Akses::guruId();
        $semuaJadwal = JadwalPelajaran::with(['mapel', 'kelas'])->where('id_guru', $guruId)->get();

        // kelas => daftar mapel yang diajar (untuk dropdown bertingkat)
        $kelasList = $semuaJadwal->pluck('kelas')->unique('id_kelas')->sortBy('nama_kelas')->values();
        $mapelPerKelas = $semuaJadwal->groupBy('id_kelas')->map(
            fn ($g) => $g->unique('id_mapel')->map(fn ($j) => [
                'id' => $j->id_mapel,
                'nama' => $j->mapel->nama_mapel,
            ])->values()
        );

        $tanggal = $this->tanggalDariRequest($request);
        $kelasId = $request->integer('kelas') ?: null;
        $mapelId = $request->integer('mapel') ?: null;

        $jadwal = null;
        $siswa = collect();
        $catatan = collect();

        if ($kelasId && $mapelId) {
            $jadwal = $this->cariJadwal($guruId, $kelasId, $mapelId, $tanggal);
            if (! $jadwal) {
                return redirect()->route('absensi.index')
                    ->withErrors(['mapel' => 'Anda tidak mengajar mata pelajaran tersebut di kelas yang dipilih.']);
            }
            $jadwal->load(['mapel', 'kelas']);
            $siswa = Siswa::where('id_kelas', $kelasId)->orderBy('nis')->get();
            $catatan = Absensi::where('id_jadwal', $jadwal->id_jadwal)
                ->whereDate('tanggal', $tanggal->toDateString())
                ->get()->keyBy('id_siswa');
        }

        return view('absensi.index', [
            'kelasList' => $kelasList,
            'mapelPerKelas' => $mapelPerKelas,
            'kelasId' => $kelasId,
            'mapelId' => $mapelId,
            'tanggal' => $tanggal,
            'jadwal' => $jadwal,
            'siswa' => $siswa,
            'catatan' => $catatan,
            'toleransi' => config('absensi.toleransi_menit'),
        ]);
    }

    /** Simpan (buat baru atau edit) absensi satu pertemuan. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas' => ['required', 'integer'],
            'mapel' => ['required', 'integer'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', 'array'],
            'status.*' => ['in:'.implode(',', array_keys(config('absensi.status')))],
            'keterangan' => ['nullable', 'array'],
            'keterangan.*' => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal.before_or_equal' => 'Tanggal absensi tidak boleh melewati hari ini.',
            'status.required' => 'Status absensi wajib diisi.',
        ]);

        $tanggal = Carbon::parse($data['tanggal']);
        $jadwal = $this->cariJadwal(Akses::guruId(), (int) $data['kelas'], (int) $data['mapel'], $tanggal);
        abort_unless($jadwal, 403, 'Anda tidak mengajar mata pelajaran ini di kelas tersebut.');

        $siswa = Siswa::where('id_kelas', $jadwal->id_kelas)->get();
        $ada = Absensi::where('id_jadwal', $jadwal->id_jadwal)
            ->whereDate('tanggal', $tanggal->toDateString())
            ->get()->keyBy('id_siswa');

        $sekarang = Carbon::now();
        $jumlahBaru = 0;
        $jumlahUbah = 0;

        foreach ($siswa as $s) {
            $status = $data['status'][$s->id_siswa] ?? 'hadir';
            $ket = trim((string) ($data['keterangan'][$s->id_siswa] ?? '')) ?: null;
            $lama = $ada->get($s->id_siswa);

            if (! $lama) {
                Absensi::create([
                    'id_jadwal' => $jadwal->id_jadwal,
                    'id_siswa' => $s->id_siswa,
                    'tanggal' => $tanggal->toDateString(),
                    'status' => $status,
                    'jam_absen' => $sekarang->format('H:i:s'),
                    'keterlambatan' => $this->hitungKeterlambatan($jadwal, $tanggal, $sekarang),
                    'keterangan' => $ket,
                ]);
                $jumlahBaru++;
                continue;
            }

            $berubah = $lama->status !== $status || ($lama->keterangan ?? null) !== $ket;
            if ($berubah) {
                $lama->status = $status;
                $lama->keterangan = $ket;
                // Jika status diubah guru, hasil validasi wali kelas sebelumnya dianggap perlu dicek ulang
                if ($lama->isDirty('status')) {
                    $lama->validator = null;
                    $lama->waktu_validasi = null;
                }
                $lama->save();
                $jumlahUbah++;
            }
        }

        $pesan = $jumlahBaru > 0
            ? "Absensi {$jadwal->mapel->nama_mapel} berhasil disimpan ({$jumlahBaru} siswa)."
            : ($jumlahUbah > 0 ? "Perubahan absensi berhasil disimpan ({$jumlahUbah} data diperbarui)." : 'Tidak ada perubahan data.');

        return redirect()
            ->route('absensi.index', ['kelas' => $jadwal->id_kelas, 'mapel' => $jadwal->id_mapel, 'tanggal' => $tanggal->toDateString()])
            ->with('sukses', $pesan);
    }

    private function tanggalDariRequest(Request $request): Carbon
    {
        try {
            $t = $request->filled('tanggal') ? Carbon::parse($request->query('tanggal')) : Carbon::today();
        } catch (\Throwable) {
            $t = Carbon::today();
        }

        return $t->startOfDay();
    }

    /** Pilih jadwal guru untuk kelas+mapel; utamakan yang harinya cocok dengan tanggal. */
    private function cariJadwal(?int $guruId, int $kelasId, int $mapelId, Carbon $tanggal): ?JadwalPelajaran
    {
        $daftar = JadwalPelajaran::where('id_guru', $guruId ?? 0)
            ->where('id_kelas', $kelasId)
            ->where('id_mapel', $mapelId)
            ->orderBy('jam_mulai')
            ->get();

        return $daftar->firstWhere('hari', Akses::namaHari($tanggal)) ?? $daftar->first();
    }

    /**
     * Keterlambatan (menit) = selisih jam absensi dengan jam mulai pelajaran,
     * hanya jika absensi dicatat pada hari yang sama dan melewati batas toleransi.
     */
    private function hitungKeterlambatan(JadwalPelajaran $jadwal, Carbon $tanggal, Carbon $sekarang): int
    {
        if (! $tanggal->isSameDay($sekarang)) {
            return 0;
        }

        $mulai = $sekarang->copy()->setTimeFromTimeString($jadwal->jam_mulai);
        $selisih = $mulai->diffInMinutes($sekarang, false);

        return $selisih > config('absensi.toleransi_menit') ? (int) $selisih : 0;
    }
}
