<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class GuruController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Guru::query()->with(['user', 'kelasWali']);

            return DataTables::of($query)
                ->addColumn('email', fn (Guru $g) => $g->user?->email ?? '-')
                ->addColumn('peran', fn (Guru $g) => $g->user?->isWaliKelas()
                    ? '<span class="badge badge-ok">Wali Kelas</span>'
                    : '<span class="badge">Guru</span>')
                ->addColumn('wali_kelas', fn (Guru $g) => $g->kelasWali->pluck('nama_kelas')->join(', ') ?: '-')
                ->addColumn('aksi', function (Guru $g) {
                    $editUrl = route('admin.guru.edit', $g);
                    $resetUrl = route('admin.guru.reset-pin', $g);
                    $delUrl = route('admin.guru.destroy', $g);
                    $csrf = csrf_field();
                    $put = method_field('PUT');
                    $del = method_field('DELETE');
                    $namaEsc = e(addslashes($g->nama));

                    return '<a href="'.$editUrl.'" class="btn btn-ghost" style="padding:6px 10px">Ubah</a> '
                        .'<form method="POST" action="'.$resetUrl.'" style="display:inline" onsubmit="return confirm(\'Reset PIN acak 6 digit untuk '.$namaEsc.'?\')">'
                        .$csrf.$put.'<input type="hidden" name="mode" value="acak">'
                        .'<button type="submit" class="btn btn-ghost" style="padding:6px 10px">Reset PIN</button></form> '
                        .'<form method="POST" action="'.$delUrl.'" style="display:inline" onsubmit="return confirm(\'Yakin ingin menghapus guru '.$namaEsc.'?\')">'
                        .$csrf.$del.'<button type="submit" class="btn btn-danger" style="padding:6px 10px">Hapus</button></form>';
                })
                ->rawColumns(['peran', 'aksi'])
                ->make(true);
        }

        return view('admin.guru.index');
    }

    public function create()
    {
        return view('admin.guru.form', [
            'guru' => new Guru(),
            'mode' => 'tambah',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'pin' => ['required', 'digits_between:4,10'],
        ], [
            'nama.required' => 'Nama guru wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'pin.required' => 'PIN wajib diisi.',
            'pin.digits_between' => 'PIN harus terdiri dari 4 sampai 10 angka.',
        ]);

        // Simpan akun user dan profil guru sekaligus dalam satu transaksi DB
        DB::transaction(function () use ($data) {
            $user = User::create([
                'nama' => $data['nama'],
                'email' => strtolower($data['email']),
                'pin' => $data['pin'],
                'role' => 'guru',
            ]);

            Guru::create([
                'id_user' => $user->id_user,
                'nama' => $data['nama'],
            ]);
        });

        return redirect()->route('admin.guru.index')->with('sukses', 'Data guru berhasil ditambahkan.');
    }

    public function edit(Guru $guru)
    {
        $guru->load('user');

        return view('admin.guru.form', [
            'guru' => $guru,
            'mode' => 'ubah',
        ]);
    }

    public function update(Request $request, Guru $guru): RedirectResponse
    {
        $guru->load('user');

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($guru->id_user, 'id_user'),
            ],
        ], [
            'nama.required' => 'Nama guru wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
        ]);

        DB::transaction(function () use ($guru, $data) {
            $guru->update(['nama' => $data['nama']]);
            $guru->user->update([
                'nama' => $data['nama'],
                'email' => strtolower($data['email']),
            ]);
        });

        return redirect()->route('admin.guru.index')->with('sukses', 'Data guru berhasil diperbarui.');
    }

    public function resetPin(Request $request, Guru $guru): RedirectResponse
    {
        $guru->load('user');

        // Mode 'manual' pakai input admin; selain itu generate 6 digit angka acak
        $mode = $request->input('mode', 'acak');

        if ($mode === 'manual') {
            $data = $request->validate([
                'pin_baru' => ['required', 'digits_between:4,10'],
            ], [
                'pin_baru.required' => 'PIN baru wajib diisi.',
                'pin_baru.digits_between' => 'PIN harus terdiri dari 4 sampai 10 angka.',
            ]);
            $pinBaru = $data['pin_baru'];
        } else {
            $pinBaru = (string) random_int(100000, 999999);
        }

        // Simpan PIN baru (otomatis ter-hash oleh cast di model User)
        $guru->user->update(['pin' => $pinBaru]);

        return back()
            ->with('sukses', "PIN untuk {$guru->nama} berhasil direset.")
            ->with('pin_baru_tampil', [
                'nama' => $guru->nama,
                'email' => $guru->user->email,
                'pin' => $pinBaru,
            ]);
    }

    public function destroy(Request $request, Guru $guru): RedirectResponse
    {
        $guru->load('user');

        if ($guru->id_user === $request->user()->id_user) {
            return back()->withErrors(['hapus' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        if ($guru->user && $guru->user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['hapus' => 'Minimal harus ada satu administrator di sistem.']);
        }

        if (JadwalPelajaran::where('id_guru', $guru->id_guru)->exists()) {
            return back()->withErrors(['hapus' => "Guru {$guru->nama} tidak dapat dihapus karena masih memiliki jadwal pelajaran."]);
        }

        if (Kelas::where('id_wali_guru', $guru->id_guru)->exists()) {
            return back()->withErrors(['hapus' => "Guru {$guru->nama} tidak dapat dihapus karena masih menjadi wali kelas."]);
        }

        DB::transaction(function () use ($guru) {
            $user = $guru->user;
            $guru->delete();
            if ($user) {
                $user->delete();
            }
        });

        return redirect()->route('admin.guru.index')->with('sukses', 'Data guru berhasil dihapus.');
    }
}
