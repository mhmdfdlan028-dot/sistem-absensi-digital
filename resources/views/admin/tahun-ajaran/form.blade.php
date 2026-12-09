@extends('layouts.app')
@section('title', $mode === 'tambah' ? 'Tambah Tahun Ajaran' : 'Ubah Tahun Ajaran')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $mode === 'tambah' ? 'Tambah Tahun Ajaran' : 'Ubah Tahun Ajaran' }}</h1>
        <div class="crumb">Admin <span>›</span> <a href="{{ route('admin.tahun-ajaran.index') }}">Tahun Ajaran</a> <span>›</span> {{ $mode === 'tambah' ? 'Tambah' : 'Ubah' }}</div>
    </div>
</div>

<div class="card" style="max-width:560px">
    <form method="POST" action="{{ $mode === 'tambah' ? route('admin.tahun-ajaran.store') : route('admin.tahun-ajaran.update', $tahunAjaran) }}" style="display:flex;flex-direction:column;gap:14px">
        @csrf
        @if($mode === 'ubah') @method('PUT') @endif

        <div class="field">
            <label for="tahun_ajaran">Tahun Ajaran</label>
            <input class="input" type="text" id="tahun_ajaran" name="tahun_ajaran" value="{{ old('tahun_ajaran', $tahunAjaran->tahun_ajaran) }}" placeholder="Contoh: 2026/2027" required>
        </div>

        <div class="field">
            <label for="semester">Semester</label>
            <select class="input" id="semester" name="semester" required>
                <option value="">-- Pilih Semester --</option>
                <option value="Ganjil" @selected(old('semester', $tahunAjaran->semester) === 'Ganjil')>Ganjil</option>
                <option value="Genap" @selected(old('semester', $tahunAjaran->semester) === 'Genap')>Genap</option>
            </select>
        </div>

        <div class="grid-2" style="grid-template-columns:1fr 1fr;gap:12px">
            <div class="field">
                <label for="tanggal_mulai">Tanggal Mulai</label>
                <input class="input" type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', $tahunAjaran->tanggal_mulai?->format('Y-m-d')) }}" required>
            </div>
            <div class="field">
                <label for="tanggal_selesai">Tanggal Selesai</label>
                <input class="input" type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai', $tahunAjaran->tanggal_selesai?->format('Y-m-d')) }}" required>
            </div>
        </div>

        <div style="display:flex;gap:10px;margin-top:6px">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>
</div>
@endsection
