@extends('layouts.app')
@section('title', $mode === 'tambah' ? 'Tambah Jadwal' : 'Ubah Jadwal')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $mode === 'tambah' ? 'Tambah Jadwal' : 'Ubah Jadwal' }}</h1>
        <div class="crumb">Admin <span>›</span> <a href="{{ route('admin.jadwal.index') }}">Jadwal</a> <span>›</span> {{ $mode === 'tambah' ? 'Tambah' : 'Ubah' }}</div>
    </div>
</div>

<div class="card" style="max-width:560px">
    <form method="POST" action="{{ $mode === 'tambah' ? route('admin.jadwal.store') : route('admin.jadwal.update', $jadwal) }}" style="display:flex;flex-direction:column;gap:14px">
        @csrf
        @if($mode === 'ubah') @method('PUT') @endif

        <div class="field">
            <label for="id_kelas">Kelas</label>
            <select class="input" id="id_kelas" name="id_kelas" required>
                <option value="">-- Pilih Kelas --</option>
                @foreach($kelasList as $k)
                    <option value="{{ $k->id_kelas }}" @selected(old('id_kelas', $jadwal->id_kelas) == $k->id_kelas)>{{ $k->nama_kelas }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="id_mapel">Mata Pelajaran</label>
            <select class="input" id="id_mapel" name="id_mapel" required>
                <option value="">-- Pilih Mata Pelajaran --</option>
                @foreach($mapelList as $m)
                    <option value="{{ $m->id_mapel }}" @selected(old('id_mapel', $jadwal->id_mapel) == $m->id_mapel)>{{ $m->nama_mapel }} ({{ $m->kode_mapel }})</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="id_guru">Guru</label>
            <select class="input" id="id_guru" name="id_guru" required>
                <option value="">-- Pilih Guru --</option>
                @foreach($guruList as $g)
                    <option value="{{ $g->id_guru }}" @selected(old('id_guru', $jadwal->id_guru) == $g->id_guru)>{{ $g->nama }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="hari">Hari</label>
            <select class="input" id="hari" name="hari" required>
                <option value="">-- Pilih Hari --</option>
                @foreach($hariList as $h)
                    <option value="{{ $h }}" @selected(old('hari', $jadwal->hari) === $h)>{{ $h }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid-2" style="grid-template-columns:1fr 1fr;gap:12px">
            <div class="field">
                <label for="jam_mulai">Jam Mulai</label>
                <input class="input" type="time" id="jam_mulai" name="jam_mulai" value="{{ old('jam_mulai', $jadwal->jam_mulai ? substr($jadwal->jam_mulai, 0, 5) : '') }}" required>
            </div>
            <div class="field">
                <label for="jam_selesai">Jam Selesai</label>
                <input class="input" type="time" id="jam_selesai" name="jam_selesai" value="{{ old('jam_selesai', $jadwal->jam_selesai ? substr($jadwal->jam_selesai, 0, 5) : '') }}" required>
            </div>
        </div>

        <div style="display:flex;gap:10px;margin-top:6px">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ route('admin.jadwal.index') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>
</div>
@endsection
