@extends('layouts.app')
@section('title', 'Kelola Guru')

@section('content')
<div class="page-head">
    <div>
        <h1>Kelola Guru</h1>
        <div class="crumb">Admin <span>›</span> Guru</div>
    </div>
    <a href="{{ route('admin.guru.create') }}" class="btn btn-primary">+ Tambah Guru</a>
</div>

@if(session('pin_baru_tampil'))
    @php($info = session('pin_baru_tampil'))
    <div class="alert alert-ok" style="margin-bottom:16px">
        <x-icon name="lock" :size="18"/>
        <div>
            <b>PIN Baru untuk {{ $info['nama'] }} ({{ $info['email'] }}):</b>
            <code style="font-size:16px;font-weight:700;padding:2px 8px;background:#fff;border-radius:4px;margin:0 6px">{{ $info['pin'] }}</code>
            <small>(Catat sekarang, PIN ini hanya ditampilkan sekali)</small>
        </div>
    </div>
@endif

<div class="card" style="margin-bottom:16px">
    <form method="GET" action="{{ route('admin.guru.index') }}" style="display:flex;gap:10px;flex-wrap:wrap">
        <input class="input" type="text" name="cari" value="{{ $cari }}" placeholder="Cari nama atau email guru..." style="max-width:320px">
        <button class="btn btn-primary" type="submit">Cari</button>
        @if($cari !== '')
            <a href="{{ route('admin.guru.index') }}" class="btn btn-ghost">Reset</a>
        @endif
    </form>
</div>

<div class="card">
    <div style="overflow-x:auto">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Wali Kelas</th>
                    <th style="text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($guru as $g)
                    <tr>
                        <td><b>{{ $g->nama }}</b></td>
                        <td>{{ $g->user?->email ?? '-' }}</td>
                        <td>
                            @if($g->user?->isWaliKelas())
                                <span class="badge badge-ok">Wali Kelas</span>
                            @else
                                <span class="badge">Guru</span>
                            @endif
                        </td>
                        <td>{{ $g->kelasWali->pluck('nama_kelas')->join(', ') ?: '-' }}</td>
                        <td style="text-align:right;white-space:nowrap">
                            <a href="{{ route('admin.guru.edit', $g) }}" class="btn btn-ghost" style="padding:6px 10px">Ubah</a>

                            <form method="POST" action="{{ route('admin.guru.reset-pin', $g) }}" style="display:inline" onsubmit="return confirm('Reset PIN acak 6 digit untuk {{ addslashes($g->nama) }}?')">
                                @csrf @method('PUT')
                                <input type="hidden" name="mode" value="acak">
                                <button type="submit" class="btn btn-ghost" style="padding:6px 10px">Reset PIN</button>
                            </form>

                            <form method="POST" action="{{ route('admin.guru.destroy', $g) }}" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus guru {{ addslashes($g->nama) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger" style="padding:6px 10px">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center;color:var(--muted)">Tidak ada data guru.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px">
        {{ $guru->links() }}
    </div>
</div>
@endsection
