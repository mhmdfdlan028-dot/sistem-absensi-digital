@extends('layouts.app')
@section('title', 'Pengaturan')

@section('content')
<div class="page-head"><div><h1>Pengaturan</h1><div class="crumb">Dashboard <span>›</span> Pengaturan</div></div></div>

<div class="grid-2" style="grid-template-columns:1fr 1fr">
    <div class="card">
        <h3>Profil Pengguna</h3>
        <div style="display:flex;gap:16px;align-items:center;margin-bottom:16px">
            <span class="avatar" style="width:64px;height:64px;font-size:22px">{{ $user->inisial }}</span>
            <div><b style="font-size:16px">{{ $user->nama }}</b><div class="crumb">{{ $user->isAdmin() ? 'Administrator' : ($user->isWaliKelas() ? 'Wali Kelas' : 'Guru') }}</div></div>
        </div>
        <table class="tbl"><tbody>
            <tr><td style="width:110px;color:var(--muted)">Email</td><td>{{ $user->email }}</td></tr>
            <tr><td style="color:var(--muted)">Peran</td><td>{{ $user->isAdmin() ? 'Administrator' : ($user->isWaliKelas() ? 'Wali Kelas (guru + validasi kelas)' : 'Guru') }}</td></tr>
            <tr><td style="color:var(--muted)">Batas toleransi terlambat</td><td>{{ $toleransi }} menit setelah jam mulai</td></tr>
        </tbody></table>
    </div>

    <div class="card">
        <h3>Ubah PIN</h3>
        <form method="POST" action="{{ route('pengaturan.pin') }}" style="display:flex;flex-direction:column;gap:14px">
            @csrf @method('PUT')
            <div class="field"><label for="pin_lama">PIN lama</label><input class="input" type="password" id="pin_lama" name="pin_lama" inputmode="numeric" autocomplete="current-password" required></div>
            <div class="field"><label for="pin_baru">PIN baru (4–10 angka)</label><input class="input" type="password" id="pin_baru" name="pin_baru" inputmode="numeric" autocomplete="new-password" required></div>
            <div class="field"><label for="pin_baru_confirmation">Ulangi PIN baru</label><input class="input" type="password" id="pin_baru_confirmation" name="pin_baru_confirmation" inputmode="numeric" autocomplete="new-password" required></div>
            <button class="btn btn-primary"><x-icon name="lock" :size="16"/> Simpan PIN</button>
        </form>
    </div>
</div>
@endsection
