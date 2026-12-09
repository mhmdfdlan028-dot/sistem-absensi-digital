@extends('layouts.app')
@section('title', 'Validasi Absensi')

@section('content')
<div class="page-head">
    <div><h1>Validasi Absensi Kelas</h1>
        <div class="crumb">Dashboard <span>›</span> Validasi · Kelas {{ $kelasWali->pluck('nama_kelas')->join(', ') ?: '-' }}</div></div>
</div>

@if($jumlahBelum > 0)
    <div class="alert alert-info"><x-icon name="info" :size="18"/> Terdapat <b>{{ $jumlahBelum }}</b> data absensi yang perlu divalidasi.</div>
@endif

<div class="tabs">
    <a href="{{ route('validasi.index', ['tampil' => 'belum']) }}" class="{{ $tampil === 'belum' ? 'active' : '' }}">Perlu divalidasi</a>
    <a href="{{ route('validasi.index', ['tampil' => 'sudah']) }}" class="{{ $tampil === 'sudah' ? 'active' : '' }}">Sudah divalidasi</a>
    <a href="{{ route('validasi.index', ['tampil' => 'semua']) }}" class="{{ $tampil === 'semua' ? 'active' : '' }}">Semua ketidakhadiran</a>
</div>

<div class="card">
    <div class="table-wrap"><table class="tbl">
        <thead><tr><th>No</th><th>Nama Siswa</th><th>Mapel</th><th>Tanggal</th><th>Status Awal</th><th>Status Validasi</th><th>Keterangan</th><th class="c">Aksi</th></tr></thead>
        <tbody>
        @forelse($data as $i => $a)
            <tr>
                <td>{{ $data->firstItem() + $i }}</td>
                <td class="nowrap"><b>{{ $a->siswa->nama }}</b><div class="row-note">{{ $a->jadwal->kelas->nama_kelas }}</div></td>
                <td class="nowrap">{{ $a->jadwal->mapel->nama_mapel }}</td>
                <td class="nowrap">{{ $a->tanggal->translatedFormat('D, d M Y') }}</td>
                <td><span class="badge b-{{ $a->status }}">{{ config('absensi.status')[$a->status] }}</span></td>
                <td style="min-width:130px">
                    <select class="select" style="padding:7px 30px 7px 10px" name="status" form="f{{ $a->id_absensi }}">
                        @foreach(config('absensi.status') as $key => $label)<option value="{{ $key }}" @selected($a->status === $key)>{{ $label }}</option>@endforeach
                    </select>
                    @if($a->validator)<div class="row-note">✓ Divalidasi {{ $a->waktu_validasi?->translatedFormat('d M, H:i') }}</div>@endif
                </td>
                <td style="min-width:180px"><input class="input" style="padding:7px 10px" type="text" name="keterangan" maxlength="500" value="{{ $a->keterangan }}" placeholder="Tambah keterangan" form="f{{ $a->id_absensi }}"></td>
                <td class="c"><button class="btn btn-success btn-sm" form="f{{ $a->id_absensi }}">Simpan</button></td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="empty"><x-icon name="shield-check" :size="38"/><div>
                @if($tampil === 'belum') Tidak ada absensi yang perlu divalidasi. 🎉 @else Tidak ada data. @endif</div></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    @foreach($data as $a)
        <form id="f{{ $a->id_absensi }}" method="POST" action="{{ route('validasi.update', $a) }}">@csrf @method('PUT')</form>
    @endforeach
    <div class="pager-row"><span>Menampilkan {{ $data->firstItem() ?? 0 }} - {{ $data->lastItem() ?? 0 }} dari {{ $data->total() }} data</span>{{ $data->links('partials.pagination') }}</div>
</div>
@endsection
