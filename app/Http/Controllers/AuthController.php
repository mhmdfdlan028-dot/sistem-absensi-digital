<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function landing()
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('dashboard');
        }

        if (session('tamu') === true) {
            return redirect()->route('dashboard');
        }

        return view('landing');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        // Validasi form: email & PIN wajib diisi
        $data = $request->validate([
            'email' => ['required', 'email'],
            'pin' => ['required', 'string'],
        ]);

        $kunci = 'login:'.strtolower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan login. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.',
            ]);
        }

        // PIN berperan sebagai "password" pada proses autentikasi
        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['pin']], $request->boolean('ingat'))) {
            RateLimiter::hit($kunci, 60);
            throw ValidationException::withMessages(['email' => 'Email atau PIN salah.']);
        }

        RateLimiter::clear($kunci);
        $request->session()->forget('tamu');
        $request->session()->regenerate();

        $tujuan = $request->user()->isAdmin() ? route('admin.dashboard') : route('dashboard');

        return redirect()->intended($tujuan);
    }

    public function masukTamu(Request $request): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->put('tamu', true);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('sukses', 'Anda telah keluar dari sistem.');
    }
}
