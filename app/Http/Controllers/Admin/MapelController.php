<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPelajaran;
use App\Models\MataPelajaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class MapelController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = MataPelajaran::query()->withCount('jadwal');

            return DataTables::of($query)
                ->editColumn('kode_mapel', fn (MataPelajaran $m) => '<span class="badge">'.e($m->kode_mapel).'</span>')
                ->addColumn('aksi', function (MataPelajaran $m) {
                    $editUrl = route('admin.mapel.edit', $m);
                    $delUrl = route('admin.mapel.destroy', $m);
                    $csrf = csrf_field();
                    $del = method_field('DELETE');
                    $namaEsc = e(addslashes($m->nama_mapel));

                    return '<a href="'.$editUrl.'" class="btn btn-ghost" style="padding:6px 10px">Ubah</a> '
                        .'<form method="POST" action="'.$delUrl.'" style="display:inline" onsubmit="return confirm(\'Yakin ingin menghapus mata pelajaran '.$namaEsc.'?\')">'
                        .$csrf.$del.'<button type="submit" class="btn btn-danger" style="padding:6px 10px">Hapus</button></form>';
                })
                ->rawColumns(['kode_mapel', 'aksi'])
                ->make(true);
        }

        return view('admin.mapel.index');
    }

    public function create()
    {
        return view('admin.mapel.form', [
            'mapel' => new MataPelajaran(),
            'mode' => 'tambah',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_mapel' => ['required', 'string', 'max:100'],
            'kode_mapel' => ['required', 'string', 'max:20', 'unique:mata_pelajaran,kode_mapel'],
        ], [
            'nama_mapel.required' => 'Nama mata pelajaran wajib diisi.',
            'kode_mapel.required' => 'Kode mata pelajaran wajib diisi.',
            'kode_mapel.unique' => 'Kode mata pelajaran sudah terdaftar.',
        ]);

        MataPelajaran::create([
            'nama_mapel' => $data['nama_mapel'],
            'kode_mapel' => strtoupper($data['kode_mapel']),
        ]);

        return redirect()->route('admin.mapel.index')->with('sukses', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function edit(MataPelajaran $mapel)
    {
        return view('admin.mapel.form', [
            'mapel' => $mapel,
            'mode' => 'ubah',
        ]);
    }

    public function update(Request $request, MataPelajaran $mapel): RedirectResponse
    {
        $data = $request->validate([
            'nama_mapel' => ['required', 'string', 'max:100'],
            'kode_mapel' => [
                'required',
                'string',
                'max:20',
                Rule::unique('mata_pelajaran', 'kode_mapel')->ignore($mapel->id_mapel, 'id_mapel'),
            ],
        ], [
            'nama_mapel.required' => 'Nama mata pelajaran wajib diisi.',
            'kode_mapel.required' => 'Kode mata pelajaran wajib diisi.',
            'kode_mapel.unique' => 'Kode mata pelajaran sudah digunakan.',
        ]);

        $mapel->update([
            'nama_mapel' => $data['nama_mapel'],
            'kode_mapel' => strtoupper($data['kode_mapel']),
        ]);

        return redirect()->route('admin.mapel.index')->with('sukses', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(MataPelajaran $mapel): RedirectResponse
    {
        // Tolak penghapusan jika mata pelajaran masih dipakai di jadwal pelajaran
        if (JadwalPelajaran::where('id_mapel', $mapel->id_mapel)->exists()) {
            return back()->withErrors(['hapus' => "Mata pelajaran {$mapel->nama_mapel} tidak dapat dihapus karena masih digunakan di jadwal pelajaran."]);
        }

        $mapel->delete();

        return redirect()->route('admin.mapel.index')->with('sukses', 'Mata pelajaran berhasil dihapus.');
    }
}
