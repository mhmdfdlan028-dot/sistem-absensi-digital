@extends('layouts.app')
@section('title', $mode === 'tambah' ? 'Tambah Siswa' : 'Ubah Siswa')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $mode === 'tambah' ? 'Tambah Siswa' : 'Ubah Siswa' }}</h1>
        <div class="crumb">Admin <span>›</span> <a href="{{ route('admin.siswa.index') }}">Siswa</a> <span>›</span> {{ $mode === 'tambah' ? 'Tambah' : 'Ubah' }}</div>
    </div>
</div>

<div class="card" style="max-width:560px">
    <form method="POST" action="{{ $mode === 'tambah' ? route('admin.siswa.store') : route('admin.siswa.update', $siswa) }}" style="display:flex;flex-direction:column;gap:14px">
        @csrf
        @if($mode === 'ubah') @method('PUT') @endif

        <div class="field">
            <label for="nis">NIS</label>
            <input class="input" type="text" id="nis" name="nis" value="{{ old('nis', $siswa->nis) }}" required>
        </div>

        <div class="field">
            <label for="nama">Nama Lengkap</label>
            <input class="input" type="text" id="nama" name="nama" value="{{ old('nama', $siswa->nama) }}" required>
        </div>

        <div class="field">
            <label for="id_kelas">Kelas</label>
            <select class="input" id="id_kelas" name="id_kelas" required>
                <option value="">-- Pilih Kelas --</option>
                @foreach($kelasList as $k)
                    <option value="{{ $k->id_kelas }}" @selected(old('id_kelas', $siswa->id_kelas) == $k->id_kelas)>
                        {{ $k->nama_kelas }}
                    </option>
                @endforeach
            </select>
        </div>

        <div style="display:flex;gap:10px;margin-top:6px">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ route('admin.siswa.index') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>
</div>
@endsection
