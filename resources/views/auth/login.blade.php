<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — SMP Islam Miftahul Huda</title>
    <link rel="icon" href="{{ asset('images/logo-sekolah.jpeg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="login">
    <section class="login-side">
        <img class="logo" src="{{ asset('images/logo-sekolah.jpeg') }}" alt="Logo SMP Islam Miftahul Huda">
        <h2>SMP Islam<br>Miftahul Huda</h2>
        <h3>Megamendung - Bogor</h3>
        <q>"Berilmu, Berakhlak, dan Berprestasi"</q>
        <div class="bar"></div>
    </section>
    <section class="login-form">
        <div class="box">
            <a href="{{ route('landing') }}" class="back-home">← Kembali ke beranda</a>
            <h1>Selamat Datang 👋</h1>
            <p class="sub">Silakan login untuk melanjutkan ke sistem</p>

            @if(session('sukses'))<div class="alert alert-ok"><x-icon name="check" :size="18"/> {{ session('sukses') }}</div>@endif
            @if($errors->any())
                <div class="alert alert-err"><x-icon name="alert" :size="18"/><div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
            @endif

            <form method="POST" action="{{ route('login.proses') }}" novalidate>
                @csrf
                <div class="input-icon">
                    <x-icon name="mail" :size="18"/>
                    <input class="input" type="email" name="email" value="{{ old('email') }}" placeholder="Email" autocomplete="username" autofocus required>
                </div>
                <div class="input-icon">
                    <x-icon name="lock" :size="18"/>
                    <input class="input" type="password" id="pin" name="pin" placeholder="PIN" inputmode="numeric" autocomplete="current-password" required>
                    <button type="button" class="toggle" data-toggle-pin="pin" aria-label="Tampilkan PIN">
                        <span class="on"><x-icon name="eye" :size="18"/></span><span class="off" style="display:none"><x-icon name="eye-off" :size="18"/></span>
                    </button>
                </div>
                <button class="btn btn-primary btn-block" style="height:48px"><x-icon name="arrow-right" :size="18"/> Masuk</button>
            </form>

            <div class="or">atau</div>
            <form method="POST" action="{{ route('tamu') }}">@csrf
                <button class="btn btn-ghost btn-block"><x-icon name="building" :size="18"/> Masuk sebagai Tamu</button>
            </form>
        </div>
    </section>
</div>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
