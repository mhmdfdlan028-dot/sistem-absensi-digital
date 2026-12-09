@extends('layouts.app')
@section('title', 'Kelola Kelas')

@section('content')
<div class="page-head">
    <div>
        <h1>Kelola Kelas</h1>
        <div class="crumb">Admin <span>›</span> Kelas</div>
    </div>
    <a href="{{ route('admin.kelas.create') }}" class="btn btn-primary">+ Tambah Kelas</a>
</div>

<div class="card" style="margin-bottom:16px">
    <form method="GET" action="{{ route('admin.kelas.index') }}" style="display:flex;gap:10px;flex-wrap:wrap">
        <input class="input" type="text" name="cari" value="{{ $cari }}" placeholder="Cari nama atau tingkat kelas..." style="max-width:320px">
        <button class="btn btn-primary" type="submit">Cari</button>
        @if($cari !== '')
            <a href="{{ route('admin.kelas.index') }}" class="btn btn-ghost">Reset</a>
        @endif
    </form>
</div>

<div class="card">
    <div style="overflow-x:auto">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Nama Kelas</th>
                    <th>Tingkat</th>
                    <th>Wali Kelas</th>
                    <th>Siswa</th>
                    <th>Jadwal</th>
                    <th style="text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kelas as $k)
                    <tr>
                        <td><b>{{ $k->nama_kelas }}</b></td>
                        <td>{{ $k->tingkat }}</td>
                        <td>
                            @if($k->waliKelas)
                                {{ $k->waliKelas->nama }}
                            @else
                                <span class="badge badge-warn">Belum ada</span>
                            @endif
                        </td>
                        <td>{{ $k->siswa_count }}</td>
                        <td>{{ $k->jadwal_count }}</td>
                        <td style="text-align:right;white-space:nowrap">
                            <a href="{{ route('admin.kelas.edit', $k) }}" class="btn btn-ghost" style="padding:6px 10px">Ubah</a>
                            <form method="POST" action="{{ route('admin.kelas.destroy', $k) }}" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus kelas {{ addslashes($k->nama_kelas) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger" style="padding:6px 10px">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--muted)">Tidak ada data kelas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px">
        {{ $kelas->links() }}
    </div>
</div>
@endsection
