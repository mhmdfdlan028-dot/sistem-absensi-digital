@extends('layouts.app')
@section('title', 'Daftar Siswa')

@section('content')
<div class="page-head">
    <div><h1>Daftar Siswa</h1><div class="crumb">Dashboard <span>›</span> Daftar Siswa</div></div>
</div>

<form method="GET" class="filters">
    <div class="field"><label>Kelas</label>
        <select class="select" name="kelas" onchange="this.form.submit()">
            <option value="">Semua kelas saya</option>
            @foreach($kelasList as $k)<option value="{{ $k->id_kelas }}" @selected($kelasId == $k->id_kelas)>{{ $k->nama_kelas }}</option>@endforeach
        </select></div>
    <div class="field" style="flex:2"><label>Cari nama / NIS</label>
        <input class="input" type="search" name="q" value="{{ $q }}" placeholder="Ketik nama atau NIS siswa..."></div>
    <div class="actions"><button class="btn btn-primary"><x-icon name="search" :size="16"/> Tampilkan</button></div>
</form>

<div class="card">
    <div class="table-wrap"><table class="tbl">
        <thead><tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th>Kelas</th><th class="c">Kehadiran Semester Ini</th></tr></thead>
        <tbody>
        @forelse($siswa as $i => $s)
            @php $kh = $kehadiran->get($s->id_siswa); $p = $kh ? \App\Support\Statistik::persen($kh->hadir, $kh->total) : null; @endphp
            <tr>
                <td>{{ $siswa->firstItem() + $i }}</td>
                <td>{{ $s->nis }}</td>
                <td>{{ $s->nama }}</td>
                <td>{{ $s->kelas->nama_kelas }}</td>
                <td class="c">@if($p === null)<span class="crumb">—</span>@else<span class="pct {{ $p >= 90 ? 'good' : ($p >= 75 ? 'mid' : 'bad') }}">{{ $p }}%</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="empty">Tidak ada siswa ditemukan.</div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="pager-row">
        <span>Menampilkan {{ $siswa->firstItem() ?? 0 }} - {{ $siswa->lastItem() ?? 0 }} dari {{ $siswa->total() }} data</span>
        {{ $siswa->links('partials.pagination') }}
    </div>
</div>
@endsection
