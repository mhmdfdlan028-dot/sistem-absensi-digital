<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KelasController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));

        $kelas = Kelas::query()
            ->with('waliKelas')
            ->withCount(['siswa', 'jadwal'])
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where('nama_kelas', 'like', "%{$cari}%")
                    ->orWhere('tingkat', 'like', "%{$cari}%");
            })
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->paginate(10)
            ->withQueryString();

        return view('admin.kelas.index', [
            'kelas' => $kelas,
            'cari' => $cari,
        ]);
    }

    public function create()
    {
        $waliTerpakai = Kelas::whereNotNull('id_wali_guru')->pluck('id_wali_guru');
        $guruTersedia = Guru::whereNotIn('id_guru', $waliTerpakai)->orderBy('nama')->get();

        return view('admin.kelas.form', [
            'kelas' => new Kelas(),
            'guruTersedia' => $guruTersedia,
            'mode' => 'tambah',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_kelas' => ['required', 'string', 'max:50', 'unique:kelas,nama_kelas'],
            'tingkat' => ['required', 'string', 'max:20'],
            'id_wali_guru' => ['nullable', 'integer', 'exists:guru,id_guru', 'unique:kelas,id_wali_guru'],
        ], [
            'nama_kelas.required' => 'Nama kelas wajib diisi.',
            'nama_kelas.unique' => 'Nama kelas sudah terdaftar.',
            'tingkat.required' => 'Tingkat kelas wajib diisi.',
            'id_wali_guru.exists' => 'Guru yang dipilih tidak ditemukan.',
            'id_wali_guru.unique' => 'Guru tersebut sudah menjadi wali kelas lain.',
        ]);

        DB::transaction(function () use ($data) {
            Kelas::create([
                'nama_kelas' => $data['nama_kelas'],
                'tingkat' => $data['tingkat'],
                'id_wali_guru' => $data['id_wali_guru'] ?: null,
            ]);

            if (! empty($data['id_wali_guru'])) {
                $guru = Guru::with('user')->find($data['id_wali_guru']);
                if ($guru?->user && ! $guru->user->isAdmin()) {
                    $guru->user->update(['role' => 'wali_kelas']);
                }
            }
        });

        return redirect()->route('admin.kelas.index')->with('sukses', 'Data kelas berhasil ditambahkan.');
    }

    public function edit(Kelas $kelas)
    {
        $waliTerpakai = Kelas::whereNotNull('id_wali_guru')
            ->where('id_kelas', '!=', $kelas->id_kelas)
            ->pluck('id_wali_guru');

        $guruTersedia = Guru::whereNotIn('id_guru', $waliTerpakai)->orderBy('nama')->get();

        return view('admin.kelas.form', [
            'kelas' => $kelas,
            'guruTersedia' => $guruTersedia,
            'mode' => 'ubah',
        ]);
    }

    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validate([
            'nama_kelas' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kelas', 'nama_kelas')->ignore($kelas->id_kelas, 'id_kelas'),
            ],
            'tingkat' => ['required', 'string', 'max:20'],
            'id_wali_guru' => [
                'nullable',
                'integer',
                'exists:guru,id_guru',
                Rule::unique('kelas', 'id_wali_guru')->ignore($kelas->id_kelas, 'id_kelas'),
            ],
        ], [
            'nama_kelas.required' => 'Nama kelas wajib diisi.',
            'nama_kelas.unique' => 'Nama kelas sudah terdaftar.',
            'tingkat.required' => 'Tingkat kelas wajib diisi.',
            'id_wali_guru.exists' => 'Guru yang dipilih tidak ditemukan.',
            'id_wali_guru.unique' => 'Guru tersebut sudah menjadi wali kelas lain.',
        ]);

        DB::transaction(function () use ($kelas, $data) {
            $waliLamaId = $kelas->id_wali_guru;
            $waliBaruId = $data['id_wali_guru'] ?: null;

            $kelas->update([
                'nama_kelas' => $data['nama_kelas'],
                'tingkat' => $data['tingkat'],
                'id_wali_guru' => $waliBaruId,
            ]);

            if ($waliLamaId && $waliLamaId != $waliBaruId) {
                $masihWali = Kelas::where('id_wali_guru', $waliLamaId)->exists();
                if (! $masihWali) {
                    $guruLama = Guru::with('user')->find($waliLamaId);
                    if ($guruLama?->user && ! $guruLama->user->isAdmin()) {
                        $guruLama->user->update(['role' => 'guru']);
                    }
                }
            }

            if ($waliBaruId) {
                $guruBaru = Guru::with('user')->find($waliBaruId);
                if ($guruBaru?->user && ! $guruBaru->user->isAdmin()) {
                    $guruBaru->user->update(['role' => 'wali_kelas']);
                }
            }
        });

        return redirect()->route('admin.kelas.index')->with('sukses', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        if (Siswa::where('id_kelas', $kelas->id_kelas)->exists()) {
            return back()->withErrors(['hapus' => "Kelas {$kelas->nama_kelas} tidak dapat dihapus karena masih memiliki siswa."]);
        }

        if (JadwalPelajaran::where('id_kelas', $kelas->id_kelas)->exists()) {
            return back()->withErrors(['hapus' => "Kelas {$kelas->nama_kelas} tidak dapat dihapus karena masih memiliki jadwal pelajaran."]);
        }

        DB::transaction(function () use ($kelas) {
            $waliId = $kelas->id_wali_guru;
            $kelas->delete();

            if ($waliId && ! Kelas::where('id_wali_guru', $waliId)->exists()) {
                $guru = Guru::with('user')->find($waliId);
                if ($guru?->user && ! $guru->user->isAdmin()) {
                    $guru->user->update(['role' => 'guru']);
                }
            }
        });

        return redirect()->route('admin.kelas.index')->with('sukses', 'Data kelas berhasil dihapus.');
    }
}
