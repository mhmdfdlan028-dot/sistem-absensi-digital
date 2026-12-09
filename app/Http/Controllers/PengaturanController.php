<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PengaturanController extends Controller
{
    public function index(Request $request)
    {
        return view('pengaturan.index', [
            'user' => $request->user()->load('guru'),
            'toleransi' => config('absensi.toleransi_menit'),
        ]);
    }

    public function ubahPin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pin_lama' => ['required', 'string'],
            'pin_baru' => ['required', 'digits_between:4,10', 'confirmed'],
        ]);

        $user = $request->user();
        if (! Hash::check($data['pin_lama'], $user->pin)) {
            throw ValidationException::withMessages(['pin_lama' => 'PIN lama tidak sesuai.']);
        }

        $user->update(['pin' => $data['pin_baru']]);

        return back()->with('sukses', 'PIN berhasil diubah.');
    }
}
