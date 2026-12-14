<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class TahunAjaranController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = TahunAjaran::query()
                ->orderByDesc('is_aktif')
                ->orderByDesc('tanggal_mulai');

            return DataTables::of($query)
                ->addColumn('rentang', fn (TahunAjaran $t) => $t->tanggal_mulai->format('d/m/Y').' – '.$t->tanggal_selesai->format('d/m/Y'))
                ->addColumn('status_badge', fn (TahunAjaran $t) => $t->is_aktif
                    ? '<span class="badge badge-ok">Aktif</span>'
                    : '<span class="badge">Tidak Aktif</span>')
                ->addColumn('aksi', function (TahunAjaran $t) {
                    $csrf = csrf_field();
                    $put = method_field('PUT');
                    $del = method_field('DELETE');
                    $btnAktif = '';
                    if (! $t->is_aktif) {
                        $btnAktif = '<form method="POST" action="'.route('admin.tahun-ajaran.aktifkan', $t).'" style="display:inline" onsubmit="return confirm(\'Jadikan '.$t->tahun_ajaran.' ('.$t->semester.') sebagai tahun ajaran aktif?\')">'
                            .$csrf.$put.'<button type="submit" class="btn btn-primary" style="padding:6px 10px">Jadikan Aktif</button></form> ';
                    }

                    return $btnAktif
                        .'<a href="'.route('admin.tahun-ajaran.edit', $t).'" class="btn btn-ghost" style="padding:6px 10px">Ubah</a> '
                        .'<form method="POST" action="'.route('admin.tahun-ajaran.destroy', $t).'" style="display:inline" onsubmit="return confirm(\'Yakin ingin menghapus tahun ajaran '.$t->tahun_ajaran.' ('.$t->semester.')?\')">'
                        .$csrf.$del.'<button type="submit" class="btn btn-danger" style="padding:6px 10px">Hapus</button></form>';
                })
                ->rawColumns(['status_badge', 'aksi'])
                ->make(true);
        }

        return view('admin.tahun-ajaran.index');
    }

    public function create()
    {
        return view('admin.tahun-ajaran.form', [
            'tahunAjaran' => new TahunAjaran(),
            'mode' => 'tambah',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $this->cekTumpangTindih($data['tanggal_mulai'], $data['tanggal_selesai']);

        TahunAjaran::create($data + ['is_aktif' => false]);

        return redirect()->route('admin.tahun-ajaran.index')->with('sukses', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function edit(TahunAjaran $tahunAjaran)
    {
        return view('admin.tahun-ajaran.form', [
            'tahunAjaran' => $tahunAjaran,
            'mode' => 'ubah',
        ]);
    }

    public function update(Request $request, TahunAjaran $tahunAjaran): RedirectResponse
    {
        $data = $this->validasi($request, $tahunAjaran->id_tahun_ajaran);
        $this->cekTumpangTindih($data['tanggal_mulai'], $data['tanggal_selesai'], $tahunAjaran->id_tahun_ajaran);

        $tahunAjaran->update($data);

        return redirect()->route('admin.tahun-ajaran.index')->with('sukses', 'Tahun ajaran berhasil diperbarui.');
    }

    public function aktifkan(TahunAjaran $tahunAjaran): RedirectResponse
    {
        // Transaksi DB agar selalu hanya ada 1 tahun ajaran yang aktif
        DB::transaction(function () use ($tahunAjaran) {
            TahunAjaran::query()->update(['is_aktif' => false]);
            $tahunAjaran->update(['is_aktif' => true]);
        });

        return back()->with('sukses', "Tahun ajaran {$tahunAjaran->tahun_ajaran} ({$tahunAjaran->semester}) sekarang aktif.");
    }

    public function destroy(TahunAjaran $tahunAjaran): RedirectResponse
    {
        // Tolak penghapusan jika tahun ajaran sedang aktif
        if ($tahunAjaran->is_aktif) {
            return back()->withErrors(['hapus' => 'Tahun ajaran yang sedang aktif tidak dapat dihapus.']);
        }

        // Cek apakah sudah ada data absensi pada rentang tanggal tahun ajaran ini
        $adaAbsensi = Absensi::whereBetween('tanggal', [
            $tahunAjaran->tanggal_mulai->toDateString(),
            $tahunAjaran->tanggal_selesai->toDateString(),
        ])->exists();

        if ($adaAbsensi) {
            return back()->withErrors(['hapus' => "Tahun ajaran {$tahunAjaran->tahun_ajaran} ({$tahunAjaran->semester}) tidak dapat dihapus karena sudah memiliki data absensi pada rentang tanggal tersebut."]);
        }

        $tahunAjaran->delete();

        return redirect()->route('admin.tahun-ajaran.index')->with('sukses', 'Tahun ajaran berhasil dihapus.');
    }

    private function validasi(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'tahun_ajaran' => [
                'required',
                'regex:/^\d{4}\/\d{4}$/',
                Rule::unique('tahun_ajaran', 'tahun_ajaran')
                    ->where(fn ($q) => $q->where('semester', $request->input('semester')))
                    ->ignore($ignoreId, 'id_tahun_ajaran'),
            ],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
        ], [
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
            'tahun_ajaran.unique' => 'Kombinasi tahun ajaran dan semester sudah terdaftar.',
            'semester.required' => 'Semester wajib dipilih.',
            'semester.in' => 'Semester harus Ganjil atau Genap.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        ]);
    }

    private function cekTumpangTindih(string $mulai, string $selesai, ?int $ignoreId = null): void
    {
        // Cek apakah rentang tanggal beririsan dengan semester lain
        $bentrok = TahunAjaran::query()
            ->where('tanggal_mulai', '<=', $selesai)
            ->where('tanggal_selesai', '>=', $mulai)
            ->when($ignoreId, fn ($q) => $q->where('id_tahun_ajaran', '!=', $ignoreId))
            ->first();

        if ($bentrok) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => "Rentang tanggal tumpang tindih dengan {$bentrok->tahun_ajaran} ({$bentrok->semester}: {$bentrok->tanggal_mulai->format('d/m/Y')} - {$bentrok->tanggal_selesai->format('d/m/Y')}).",
            ]);
        }
    }
}
