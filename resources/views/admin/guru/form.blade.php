@extends('layouts.app')
@section('title', $mode === 'tambah' ? 'Tambah Guru' : 'Ubah Guru')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $mode === 'tambah' ? 'Tambah Guru' : 'Ubah Guru' }}</h1>
        <div class="crumb">Admin <span>›</span> <a href="{{ route('admin.guru.index') }}">Guru</a> <span>›</span> {{ $mode === 'tambah' ? 'Tambah' : 'Ubah' }}</div>
    </div>
</div>

<div class="card" style="max-width:560px">
    <form method="POST" action="{{ $mode === 'tambah' ? route('admin.guru.store') : route('admin.guru.update', $guru) }}" style="display:flex;flex-direction:column;gap:14px">
        @csrf
        @if($mode === 'ubah') @method('PUT') @endif

        <div class="field">
            <label for="nama">Nama Lengkap</label>
            <input class="input" type="text" id="nama" name="nama" value="{{ old('nama', $guru->nama) }}" required>
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input class="input" type="email" id="email" name="email" value="{{ old('email', $guru->user?->email) }}" required>
        </div>

        @if($mode === 'tambah')
            <div class="field">
                <label for="pin">PIN Awal (4–10 angka)</label>
                <input class="input" type="password" id="pin" name="pin" inputmode="numeric" required>
            </div>
        @endif

        <div style="display:flex;gap:10px;margin-top:6px">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ route('admin.guru.index') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>

    @if($mode === 'ubah')
        <hr style="margin:24px 0;border:none;border-top:1px solid var(--border)">
        <h3 style="margin-bottom:10px">Reset PIN Manual</h3>
        <form method="POST" action="{{ route('admin.guru.reset-pin', $guru) }}" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
            @csrf @method('PUT')
            <input type="hidden" name="mode" value="manual">
            <div class="field" style="flex:1;min-width:180px">
                <label for="pin_baru">PIN Baru (4–10 angka)</label>
                <input class="input" type="password" id="pin_baru" name="pin_baru" inputmode="numeric" required>
            </div>
            <button type="submit" class="btn btn-ghost">Simpan PIN Baru</button>
        </form>
    @endif
</div>
@endsection
