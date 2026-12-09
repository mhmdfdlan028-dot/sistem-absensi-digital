@extends('layouts.app')
@section('title', 'Kelola Tahun Ajaran')

@section('content')
<div class="page-head">
    <div>
        <h1>Kelola Tahun Ajaran</h1>
        <div class="crumb">Admin <span>›</span> Tahun Ajaran</div>
    </div>
    <a href="{{ route('admin.tahun-ajaran.create') }}" class="btn btn-primary">+ Tambah Tahun Ajaran</a>
</div>

<div class="card">
    <div class="table-wrap" style="overflow-x:auto">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Tahun Ajaran</th>
                    <th>Semester</th>
                    <th>Rentang Tanggal</th>
                    <th>Status</th>
                    <th style="text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tahunAjaran as $t)
                    <tr>
                        <td><b>{{ $t->tahun_ajaran }}</b></td>
                        <td>{{ $t->semester }}</td>
                        <td>{{ $t->tanggal_mulai->format('d/m/Y') }} – {{ $t->tanggal_selesai->format('d/m/Y') }}</td>
                        <td>
                            @if($t->is_aktif)
                                <span class="badge badge-ok">Aktif</span>
                            @else
                                <span class="badge">Tidak Aktif</span>
                            @endif
                        </td>
                        <td style="text-align:right;white-space:nowrap">
                            @unless($t->is_aktif)
                                <form method="POST" action="{{ route('admin.tahun-ajaran.aktifkan', $t) }}" style="display:inline" onsubmit="return confirm('Jadikan {{ $t->tahun_ajaran }} ({{ $t->semester }}) sebagai tahun ajaran aktif?')">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn btn-primary" style="padding:6px 10px">Jadikan Aktif</button>
                                </form>
                            @endunless
                            <a href="{{ route('admin.tahun-ajaran.edit', $t) }}" class="btn btn-ghost" style="padding:6px 10px">Ubah</a>
                            <form method="POST" action="{{ route('admin.tahun-ajaran.destroy', $t) }}" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus tahun ajaran {{ $t->tahun_ajaran }} ({{ $t->semester }})?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger" style="padding:6px 10px">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center;color:var(--muted)">Tidak ada data tahun ajaran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px">
        {{ $tahunAjaran->links() }}
    </div>
</div>
@endsection
