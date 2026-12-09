<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistem Absensi Pembelajaran Digital — SMP Islam Miftahul Huda</title>
    <link rel="icon" href="{{ asset('images/logo-sekolah.jpeg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="land">
    <header class="land-nav">
        <div class="brand"><img src="{{ asset('images/logo-sekolah.jpeg') }}" alt="Logo"><div><b>SMP Islam<br>Miftahul Huda</b></div></div>
        <nav class="land-links">
            <a href="#beranda">Beranda</a><a href="#fitur">Tentang</a><a href="#fitur">Fitur</a><a href="#kontak">Kontak</a>
            <a href="{{ route('login') }}" class="btn btn-primary btn-sm" style="border-radius:999px;padding:8px 22px">Login</a>
        </nav>
        <a href="{{ route('login') }}" class="btn btn-primary btn-sm land-mobile-login" style="border-radius:999px">Login</a>
    </header>

    <section class="land-hero" id="beranda">
        <div class="land-photo"></div>
        <div class="land-copy">
            <h1>Sistem Absensi<br>Pembelajaran Digital</h1>
            <p>Solusi modern untuk pencatatan absensi pembelajaran yang lebih cepat, akurat dan terorganisir.</p>
            <div class="land-cta">
                <a href="{{ route('login') }}" class="btn btn-primary"><x-icon name="arrow-right" :size="18"/> Login Sekarang</a>
                <a href="#fitur" class="btn btn-outline">Tentang Sistem</a>
            </div>
        </div>
        <svg class="land-wave" viewBox="0 0 1440 150" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 40 C 260 0, 520 80, 760 110 L 760 150 L 0 150 Z" fill="#e0a82e" opacity=".9"/>
            <path d="M0 70 C 300 20, 560 110, 820 128 L 820 150 L 0 150 Z" fill="#153476"/>
            <path d="M0 110 C 330 70, 700 130, 1440 120 L 1440 150 L 0 150 Z" fill="#fff"/>
        </svg>
        <div class="land-strip" id="fitur">
            <div class="land-feat">
                <div><x-icon name="calendar" :size="30"/><span><b>Absensi Real-Time</b><small>Setiap Pembelajaran</small></span></div>
                <div><x-icon name="shield-check" :size="30"/><span><b>Data Aman</b><small>& Terpercaya</small></span></div>
                <div><x-icon name="chart" :size="30"/><span><b>Rekap Lengkap</b><small>Per Semester</small></span></div>
            </div>
        </div>
    </section>
    <footer class="land-foot" id="kontak">
        © {{ date('Y') }} SMP Islam Miftahul Huda Megamendung - Bogor · Jl. Raya Puncak Gg. Muara Kavling No.58 RT 002/004 Megamendung, Bogor
    </footer>
</div>
<style>.land-mobile-login{display:none}@media(max-width:900px){.land-mobile-login{display:inline-flex}}</style>
</body>
</html>
