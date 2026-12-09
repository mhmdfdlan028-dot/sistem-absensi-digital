@extends('layouts.app')
@section('title', $mode === 'tambah' ? 'Tambah Mata Pelajaran' : 'Ubah Mata Pelajaran')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $mode === 'tambah' ? 'Tambah Mata Pelajaran' : 'Ubah Mata Pelajaran' }}</h1>
        <div class="crumb">Admin <span>›</span> <a href="{{ route('admin.mapel.index') }}">Mata Pelajaran</a> <span>›</span> {{ $mode === 'tambah' ? 'Tambah' : 'Ubah' }}</div>
    </div>
</div>

<div class="card" style="max-width:560px">
    <form method="POST" action="{{ $mode === 'tambah' ? route('admin.mapel.store') : route('admin.mapel.update', $mapel) }}" style="display:flex;flex-direction:column;gap:14px">
        @csrf
        @if($mode === 'ubah') @method('PUT') @endif

        <div class="field">
            <label for="kode_mapel">Kode Mata Pelajaran</label>
            <input class="input" type="text" id="kode_mapel" name="kode_mapel" value="{{ old('kode_mapel', $mapel->kode_mapel) }}" placeholder="Contoh: MTK" required>
        </div>

        <div class="field">
            <label for="nama_mapel">Nama Mata Pelajaran</label>
            <input class="input" type="text" id="nama_mapel" name="nama_mapel" value="{{ old('nama_mapel', $mapel->nama_mapel) }}" placeholder="Contoh: Matematika" required>
        </div>

        <div style="display:flex;gap:10px;margin-top:6px">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ route('admin.mapel.index') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>
</div>
@endsection
