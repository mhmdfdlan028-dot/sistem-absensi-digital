@extends('layouts.app')
@section('title', 'Kelola Mata Pelajaran')

@section('content')
<div class="page-head">
    <div>
        <h1>Kelola Mata Pelajaran</h1>
        <div class="crumb">Admin <span>›</span> Mata Pelajaran</div>
    </div>
    <a href="{{ route('admin.mapel.create') }}" class="btn btn-primary">+ Tambah Mapel</a>
</div>

<div class="card" style="margin-bottom:16px">
    <form method="GET" action="{{ route('admin.mapel.index') }}" class="filters" style="display:flex;gap:10px;flex-wrap:wrap">
        <input class="input" type="text" name="cari" value="{{ $cari }}" placeholder="Cari nama atau kode mapel..." style="max-width:320px">
        <button class="btn btn-primary" type="submit">Cari</button>
        @if($cari !== '')
            <a href="{{ route('admin.mapel.index') }}" class="btn btn-ghost">Reset</a>
        @endif
    </form>
</div>

<div class="card">
    <div class="table-wrap" style="overflow-x:auto">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Mata Pelajaran</th>
                    <th>Jumlah Jadwal</th>
                    <th style="text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mapel as $m)
                    <tr>
                        <td><span class="badge">{{ $m->kode_mapel }}</span></td>
                        <td><b>{{ $m->nama_mapel }}</b></td>
                        <td>{{ $m->jadwal_count }}</td>
                        <td style="text-align:right;white-space:nowrap">
                            <a href="{{ route('admin.mapel.edit', $m) }}" class="btn btn-ghost" style="padding:6px 10px">Ubah</a>
                            <form method="POST" action="{{ route('admin.mapel.destroy', $m) }}" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus mata pelajaran {{ addslashes($m->nama_mapel) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger" style="padding:6px 10px">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center;color:var(--muted)">Tidak ada data mata pelajaran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px">
        {{ $mapel->links() }}
    </div>
</div>
@endsection
