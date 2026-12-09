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

class GuruController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));

        $guru = Guru::query()
            ->with(['user', 'kelasWali'])
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where('nama', 'like', "%{$cari}%")
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$cari}%"));
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.guru.index', [
            'guru' => $guru,
            'cari' => $cari,
        ]);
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
