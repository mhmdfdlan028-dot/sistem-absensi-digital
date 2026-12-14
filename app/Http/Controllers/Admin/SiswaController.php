<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class SiswaController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $kelasId = $request->query('id_kelas');

            $query = Siswa::query()
                ->with('kelas')
                ->withCount('absensi')
                ->when($kelasId, fn ($q) => $q->where('id_kelas', $kelasId));

            return DataTables::of($query)
                ->addColumn('pilih', fn (Siswa $s) => '<input type="checkbox" name="ids[]" value="'.$s->id_siswa.'" class="cb-siswa">')
                ->addColumn('kelas_nama', fn (Siswa $s) => $s->kelas?->nama_kelas ?? '-')
                ->addColumn('aksi', function (Siswa $s) {
                    $editUrl = route('admin.siswa.edit', $s);
                    $namaEsc = e(addslashes($s->nama));

                    return '<a href="'.$editUrl.'" class="btn btn-ghost" style="padding:6px 10px">Ubah</a> '
                        .'<button type="button" class="btn btn-danger" style="padding:6px 10px" '
                        .'onclick="hapusSiswa('.$s->id_siswa.', \''.$namaEsc.'\', '.$s->absensi_count.')">Hapus</button>';
                })
                ->rawColumns(['pilih', 'aksi'])
                ->make(true);
        }

        return view('admin.siswa.index', [
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.siswa.form', [
            'siswa' => new Siswa(),
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get(),
            'mode' => 'tambah',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nis' => ['required', 'string', 'max:30', 'unique:siswa,nis'],
            'nama' => ['required', 'string', 'max:100'],
            'id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
        ], [
            'nis.required' => 'NIS wajib diisi.',
            'nis.unique' => 'NIS sudah terdaftar.',
            'nama.required' => 'Nama siswa wajib diisi.',
            'id_kelas.required' => 'Kelas wajib dipilih.',
            'id_kelas.exists' => 'Kelas tidak ditemukan.',
        ]);

        Siswa::create($data);

        return redirect()->route('admin.siswa.index')->with('sukses', 'Data siswa berhasil ditambahkan.');
    }

    public function edit(Siswa $siswa)
    {
        return view('admin.siswa.form', [
            'siswa' => $siswa,
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get(),
            'mode' => 'ubah',
        ]);
    }

    public function update(Request $request, Siswa $siswa): RedirectResponse
    {
        $data = $request->validate([
            'nis' => [
                'required',
                'string',
                'max:30',
                Rule::unique('siswa', 'nis')->ignore($siswa->id_siswa, 'id_siswa'),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
        ], [
            'nis.required' => 'NIS wajib diisi.',
            'nis.unique' => 'NIS sudah digunakan siswa lain.',
            'nama.required' => 'Nama siswa wajib diisi.',
            'id_kelas.required' => 'Kelas wajib dipilih.',
            'id_kelas.exists' => 'Kelas tidak ditemukan.',
        ]);

        $siswa->update($data);

        return redirect()->route('admin.siswa.index')->with('sukses', 'Data siswa berhasil diperbarui.');
    }

    public function pindahMassal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:siswa,id_siswa'],
            'id_kelas_tujuan' => ['required', 'integer', 'exists:kelas,id_kelas'],
        ], [
            'ids.required' => 'Pilih minimal satu siswa untuk dipindahkan.',
            'ids.min' => 'Pilih minimal satu siswa untuk dipindahkan.',
            'id_kelas_tujuan.required' => 'Pilih kelas tujuan.',
            'id_kelas_tujuan.exists' => 'Kelas tujuan tidak ditemukan.',
        ]);

        // Pindahkan semua siswa yang dicentang ke kelas tujuan dalam 1 transaksi DB
        $jumlah = DB::transaction(function () use ($data) {
            return Siswa::whereIn('id_siswa', $data['ids'])
                ->update(['id_kelas' => $data['id_kelas_tujuan']]);
        });

        return back()->with('sukses', "{$jumlah} siswa berhasil dipindahkan ke kelas baru.");
    }

    public function templateExcel(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Siswa');

        $sheet->fromArray(['NIS', 'Nama', 'Kelas'], null, 'A1');
        $sheet->fromArray(['260001', 'Contoh Siswa Satu', 'VII A'], null, 'A2');
        $sheet->fromArray(['260002', 'Contoh Siswa Dua', 'VII B'], null, 'A3');

        foreach (['A', 'B', 'C'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'template-import-siswa.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importExcel(Request $request): RedirectResponse
    {
        // Validasi file upload (.xlsx, .xls, atau .csv maksimal 5 MB)
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel atau CSV terlebih dahulu.',
            'file.mimes' => 'Format file harus .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        // Baca seluruh baris dari sheet aktif menggunakan PhpSpreadsheet
        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        // Siapkan peta nama kelas (lowercase) => id_kelas dan daftar NIS yang sudah ada
        $kelasMap = Kelas::all()->mapWithKeys(fn ($k) => [mb_strtolower(trim($k->nama_kelas)) => $k->id_kelas]);
        $nisExisting = Siswa::pluck('nis')->mapWithKeys(fn ($n) => [trim((string) $n) => true])->all();

        $berhasil = 0;
        $dilewati = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            if ($index === 0) {
                continue; // header
            }

            $baris = $index + 1;
            $nis = trim((string) ($row[0] ?? ''));
            $nama = trim((string) ($row[1] ?? ''));
            $namaKelas = trim((string) ($row[2] ?? ''));

            if ($nis === '' && $nama === '' && $namaKelas === '') {
                continue; // baris kosong
            }

            if ($nis === '' || $nama === '' || $namaKelas === '') {
                $dilewati++;
                $errors[] = "Baris {$baris}: Kolom NIS, Nama, dan Kelas wajib diisi.";
                continue;
            }

            if (isset($nisExisting[$nis])) {
                $dilewati++;
                $errors[] = "Baris {$baris}: NIS '{$nis}' sudah terdaftar.";
                continue;
            }

            $idKelas = $kelasMap[mb_strtolower($namaKelas)] ?? null;
            if (! $idKelas) {
                $dilewati++;
                $errors[] = "Baris {$baris}: Kelas '{$namaKelas}' tidak ditemukan.";
                continue;
            }

            Siswa::create([
                'nis' => $nis,
                'nama' => $nama,
                'id_kelas' => $idKelas,
            ]);

            $nisExisting[$nis] = true;
            $berhasil++;
        }

        return back()
            ->with('sukses', "Import selesai: {$berhasil} siswa berhasil ditambahkan, {$dilewati} baris dilewati.")
            ->with('import_laporan', [
                'berhasil' => $berhasil,
                'dilewati' => $dilewati,
                'errors' => $errors,
            ]);
    }

    public function destroy(Siswa $siswa): RedirectResponse
    {
        DB::transaction(function () use ($siswa) {
            $siswa->absensi()->delete();
            $siswa->delete();
        });

        return redirect()->route('admin.siswa.index')->with('sukses', "Data siswa {$siswa->nama} beserta riwayat absensinya berhasil dihapus.");
    }
}
