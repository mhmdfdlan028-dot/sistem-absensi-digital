<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPelajaran;
use App\Models\MataPelajaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MapelController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));

        $mapel = MataPelajaran::query()
            ->withCount('jadwal')
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where('nama_mapel', 'like', "%{$cari}%")
                    ->orWhere('kode_mapel', 'like', "%{$cari}%");
            })
            ->orderBy('nama_mapel')
            ->paginate(15)
            ->withQueryString();

        return view('admin.mapel.index', [
            'mapel' => $mapel,
            'cari' => $cari,
        ]);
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
        if (JadwalPelajaran::where('id_mapel', $mapel->id_mapel)->exists()) {
            return back()->withErrors(['hapus' => "Mata pelajaran {$mapel->nama_mapel} tidak dapat dihapus karena masih digunakan di jadwal pelajaran."]);
        }

        $mapel->delete();

        return redirect()->route('admin.mapel.index')->with('sukses', 'Mata pelajaran berhasil dihapus.');
    }
}
