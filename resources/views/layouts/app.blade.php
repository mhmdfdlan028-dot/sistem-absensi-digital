<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SMP Islam Miftahul Huda</title>
    <link rel="icon" href="{{ asset('images/logo-sekolah.jpeg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
    @stack('head')
</head>
<body>
@php
    $tamu = \App\Support\Akses::tamu();
    $user = auth()->user();
    $admin = $user?->isAdmin();
    $wali = $user?->isWaliKelas();
    $perlu = $wali ? \App\Support\Akses::jumlahPerluValidasi() : 0;
    $aktif = fn ($p) => request()->routeIs($p) ? 'active' : '';
@endphp
<div class="app">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <img src="{{ asset('images/logo-sekolah.jpeg') }}" alt="Logo">
            <div><b>SMP Islam<br>Miftahul Huda</b></div>
        </div>
        <nav class="nav">
            @if($admin)
                <a href="{{ route('admin.dashboard') }}" class="{{ $aktif('admin.dashboard') }}"><x-icon name="home"/> Dashboard</a>
                <a href="{{ route('admin.guru.index') }}" class="{{ $aktif('admin.guru.*') }}"><x-icon name="users"/> Guru</a>
                <a href="{{ route('admin.kelas.index') }}" class="{{ $aktif('admin.kelas.*') }}"><x-icon name="layers"/> Kelas</a>
                <a href="{{ route('admin.siswa.index') }}" class="{{ $aktif('admin.siswa.*') }}"><x-icon name="users"/> Siswa</a>
                <a href="{{ route('admin.mapel.index') }}" class="{{ $aktif('admin.mapel.*') }}"><x-icon name="book"/> Mata Pelajaran</a>
                <a href="{{ route('admin.jadwal.index') }}" class="{{ $aktif('admin.jadwal.*') }}"><x-icon name="calendar"/> Jadwal</a>
                <a href="{{ route('admin.tahun-ajaran.index') }}" class="{{ $aktif('admin.tahun-ajaran.*') }}"><x-icon name="clock"/> Tahun Ajaran</a>
                <a href="{{ route('rekap') }}" class="{{ $aktif('rekap*') }}"><x-icon name="clipboard"/> Rekap</a>
                <a href="{{ route('pengaturan') }}" class="{{ $aktif('pengaturan*') }}"><x-icon name="settings"/> Pengaturan</a>
            @else
                <a href="{{ route('dashboard') }}" class="{{ $aktif('dashboard') }}"><x-icon name="home"/> Dashboard</a>
                @unless($tamu)
                    <a href="{{ route('jadwal.index') }}" class="{{ $aktif('jadwal.*') }}"><x-icon name="calendar"/> Jadwal Pelajaran</a>
                    <a href="{{ route('siswa.index') }}" class="{{ $aktif('siswa.*') }}"><x-icon name="users"/> Daftar Siswa</a>
                    <a href="{{ route('absensi.index') }}" class="{{ $aktif('absensi.*') }}"><x-icon name="check-square"/> Absensi</a>
                    @if($wali)
                        <a href="{{ route('validasi.index') }}" class="{{ $aktif('validasi.*') }}"><x-icon name="shield-check"/> Validasi @if($perlu)<span class="count">{{ $perlu > 99 ? '99+' : $perlu }}</span>@endif</a>
                    @endif
                @endunless
                <a href="{{ route('rekap') }}" class="{{ $aktif('rekap*') }}"><x-icon name="clipboard"/> Rekap</a>
                @unless($tamu)
                    <a href="{{ route('pengaturan') }}" class="{{ $aktif('pengaturan*') }}"><x-icon name="settings"/> Pengaturan</a>
                @endunless
            @endif
        </nav>
        <div class="nav nav-foot">
            <button type="button" data-keluar><x-icon name="logout"/> Keluar</button>
        </div>
    </aside>
    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <button class="burger" id="burger" aria-label="Menu"><x-icon name="menu" :size="24"/></button>
            <div class="sp"></div>
            @if($wali)
                <a class="icon-btn" href="{{ route('validasi.index') }}" title="Absensi perlu divalidasi">
                    <x-icon name="bell" :size="22"/>@if($perlu)<span class="dot">{{ $perlu > 99 ? '99+' : $perlu }}</span>@endif
                </a>
            @else
                <span class="icon-btn"><x-icon name="bell" :size="22"/></span>
            @endif
            <div class="userchip">
                <span class="avatar">{{ $tamu ? 'T' : $user->inisial }}</span>
                <div>{{ $tamu ? 'Tamu' : \Illuminate\Support\Str::limit($user->nama, 24) }}
                    <small>{{ $tamu ? 'Hanya lihat' : ($admin ? 'Administrator' : ($wali ? 'Wali Kelas' : 'Guru')) }}</small></div>
            </div>
        </header>

        <main class="content">
            @if(session('sukses'))
                <div class="alert alert-ok" data-auto><x-icon name="check" :size="18"/> <span>{{ session('sukses') }}</span></div>
            @endif
            @if($errors->any())
                <div class="alert alert-err"><x-icon name="alert" :size="18"/>
                    <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<nav class="bottomnav">
    @if($admin)
        <a href="{{ route('admin.dashboard') }}" class="{{ $aktif('admin.dashboard') }}"><x-icon name="home"/>Beranda</a>
        <a href="{{ route('admin.guru.index') }}" class="{{ $aktif('admin.guru.*') }}"><x-icon name="users"/>Guru</a>
        <a href="{{ route('admin.kelas.index') }}" class="{{ $aktif('admin.kelas.*') }}"><x-icon name="layers"/>Kelas</a>
        <a href="{{ route('admin.siswa.index') }}" class="{{ $aktif('admin.siswa.*') }}"><x-icon name="users"/>Siswa</a>
        <a href="{{ route('admin.jadwal.index') }}" class="{{ $aktif('admin.jadwal.*') }}"><x-icon name="calendar"/>Jadwal</a>
        <a href="{{ route('rekap') }}" class="{{ $aktif('rekap*') }}"><x-icon name="clipboard"/>Rekap</a>
    @else
        <a href="{{ route('dashboard') }}" class="{{ $aktif('dashboard') }}"><x-icon name="home"/>Beranda</a>
        @unless($tamu)
            <a href="{{ route('jadwal.index') }}" class="{{ $aktif('jadwal.*') }}"><x-icon name="calendar"/>Jadwal</a>
            <a href="{{ route('absensi.index') }}" class="{{ $aktif('absensi.*') }}"><x-icon name="check-square"/>Absensi</a>
        @endunless
        <a href="{{ route('rekap') }}" class="{{ $aktif('rekap*') }}"><x-icon name="clipboard"/>Rekap</a>
        @unless($tamu)
            <a href="{{ route('pengaturan') }}" class="{{ $aktif('pengaturan*') }}"><x-icon name="settings"/>Akun</a>
        @endunless
    @endif
</nav>

{{-- Konfirmasi keluar --}}
<div class="modal" id="modalKeluar">
    <div class="modal-box">
        <div class="big"><x-icon name="logout" :size="26"/></div>
        <h3>Konfirmasi Keluar</h3>
        <p>Apakah Anda yakin ingin keluar dari sistem?</p>
        <div class="row">
            <button type="button" class="btn btn-ghost" data-tutup-modal>Batal</button>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-danger btn-block">Ya, Keluar</button></form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
