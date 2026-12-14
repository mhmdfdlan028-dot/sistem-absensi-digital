<?php

namespace App\Http\Controllers;

use App\Exports\RekapExcel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use App\Support\Akses;
use App\Support\Statistik;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;

class RekapController extends Controller
{
    public function index(Request $request)
    {
        $d = $this->siapkan($request);

        return view('rekap.index', $d + [
            'kelasList' => Akses::kelas(),
            'semesterList' => TahunAjaran::query()->distinct()->orderBy('semester')->pluck('semester'),
            'tahunList' => TahunAjaran::query()->distinct()->orderByDesc('tahun_ajaran')->pluck('tahun_ajaran'),
            'mapelList' => MataPelajaran::orderBy('nama_mapel')->get(),
            'bolehExport' => ! Akses::tamu(),
        ]);
    }

    public function pdf(Request $request)
    {
        $d = $this->siapkan($request);
        $logo = public_path('images/logo-sekolah.jpeg');
        $d['logo'] = file_exists($logo) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logo)) : null;

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('rekap.pdf', $d)->render());
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $nama = $this->namaFile($d, 'pdf');

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
        ]);
    }

    public function excel(Request $request)
    {
        $d = $this->siapkan($request);
        $nama = $this->namaFile($d, 'xlsx');

        return response()->streamDownload(function () use ($d) {
            RekapExcel::tulis($d, 'php://output');
        }, $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Validasi filter (kelas, semester, tahun ajaran wajib) lalu hitung rekap. */
    private function siapkan(Request $request): array
    {
        $kelasList = Akses::kelas();
        $aktif = Statistik::tahunAjaranAktif();

        $request->merge([
            'kelas' => $request->input('kelas', $kelasList->first()?->id_kelas),
            'semester' => $request->input('semester', $aktif?->semester),
            'tahun_ajaran' => $request->input('tahun_ajaran', $aktif?->tahun_ajaran),
            'periode' => $request->input('periode', 'semester'),
            'tanggal' => $request->input('tanggal', Carbon::today()->toDateString()),
        ]);

        $data = $request->validate([
            'kelas' => ['required', 'integer'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'mapel' => ['nullable', 'integer'],
            'periode' => ['required', 'in:semester,harian,mingguan,bulanan'],
            'tanggal' => ['required', 'date'],
        ]);

        abort_unless($kelasList->contains('id_kelas', (int) $data['kelas']), 403, 'Anda tidak memiliki akses ke kelas ini.');

        $ta = TahunAjaran::where('tahun_ajaran', $data['tahun_ajaran'])->where('semester', $data['semester'])->first();
        $kelas = Kelas::findOrFail((int) $data['kelas']);

        // Guru biasa hanya melihat rekap dari jadwal yang ia ajar; wali kelas & tamu melihat seluruh kelas
        $batasGuru = null;
        if (! Akses::tamu() && ! in_array($kelas->id_kelas, Akses::kelasWaliIds())) {
            $batasGuru = Akses::guruId();
        }

        $tgl = Carbon::parse($data['tanggal']);
        [$mulai, $selesai] = match ($data['periode']) {
            'harian' => [$tgl->toDateString(), $tgl->toDateString()],
            'mingguan' => [$tgl->copy()->startOfWeek()->toDateString(), $tgl->copy()->endOfWeek()->toDateString()],
            'bulanan' => [$tgl->copy()->startOfMonth()->toDateString(), $tgl->copy()->endOfMonth()->toDateString()],
            default => [null, null],
        };

        $rekap = $ta
            ? Statistik::rekapKelas($kelas->id_kelas, $ta, ($data['mapel'] ?? null) ? (int) $data['mapel'] : null, $batasGuru, $mulai, $selesai)
            : ['rows' => collect(), 'total' => array_fill_keys([...Statistik::STATUS, 'terlambat', 'semua'], 0), 'perTanggal' => collect()];

        $mapel = ! empty($data['mapel']) ? MataPelajaran::find($data['mapel']) : null;

        return [
            'kelas' => $kelas,
            'ta' => $ta,
            'semester' => $data['semester'],
            'tahunAjaran' => $data['tahun_ajaran'],
            'mapel' => $mapel,
            'mapelId' => $mapel?->id_mapel,
            'rekap' => $rekap,
            'dibatasi' => $batasGuru !== null,
            'periode' => $data['periode'],
            'tanggal' => $data['tanggal'],
        ];
    }

    private function namaFile(array $d, string $ext): string
    {
        $slug = fn ($s) => preg_replace('/[^A-Za-z0-9]+/', '-', trim((string) $s, ' /'));

        return 'Rekap-Absensi-'.$slug($d['kelas']->nama_kelas).'-'.$slug($d['semester']).'-'.$slug($d['tahunAjaran']).'.'.$ext;
    }
}
