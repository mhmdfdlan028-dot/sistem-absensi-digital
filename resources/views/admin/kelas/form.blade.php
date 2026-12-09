@extends('layouts.app')
@section('title', $mode === 'tambah' ? 'Tambah Kelas' : 'Ubah Kelas')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $mode === 'tambah' ? 'Tambah Kelas' : 'Ubah Kelas' }}</h1>
        <div class="crumb">Admin <span>›</span> <a href="{{ route('admin.kelas.index') }}">Kelas</a> <span>›</span> {{ $mode === 'tambah' ? 'Tambah' : 'Ubah' }}</div>
    </div>
</div>

<div class="card" style="max-width:560px">
    <form method="POST" action="{{ $mode === 'tambah' ? route('admin.kelas.store') : route('admin.kelas.update', $kelas) }}" style="display:flex;flex-direction:column;gap:14px">
        @csrf
        @if($mode === 'ubah') @method('PUT') @endif

        <div class="field">
            <label for="nama_kelas">Nama Kelas</label>
            <input class="input" type="text" id="nama_kelas" name="nama_kelas" value="{{ old('nama_kelas', $kelas->nama_kelas) }}" placeholder="Contoh: VII A" required>
        </div>

        <div class="field">
            <label for="tingkat">Tingkat</label>
            <input class="input" type="text" id="tingkat" name="tingkat" value="{{ old('tingkat', $kelas->tingkat) }}" placeholder="Contoh: VII" required>
        </div>

        <div class="field">
            <label for="id_wali_guru">Wali Kelas (opsional)</label>
            <select class="input" id="id_wali_guru" name="id_wali_guru">
                <option value="">-- Belum ditentukan --</option>
                @foreach($guruTersedia as $g)
                    <option value="{{ $g->id_guru }}" @selected(old('id_wali_guru', $kelas->id_wali_guru) == $g->id_guru)>
                        {{ $g->nama }}
                    </option>
                @endforeach
            </select>
            <small class="crumb">Satu guru hanya dapat menjadi wali untuk satu kelas.</small>
        </div>

        <div style="display:flex;gap:10px;margin-top:6px">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ route('admin.kelas.index') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>
</div>
@endsection
