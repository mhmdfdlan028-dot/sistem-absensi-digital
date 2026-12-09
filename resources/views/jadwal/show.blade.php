@extends('layouts.app')
@section('title', 'Detail Jadwal')

@section('content')
<div class="page-head">
    <div><h1>Detail Jadwal</h1><div class="crumb">Dashboard <span>›</span> Jadwal <span>›</span> {{ $jadwal->mapel->nama_mapel }}</div></div>
    <a href="{{ route('jadwal.index', ['hari' => $jadwal->hari]) }}" class="btn btn-ghost">← Kembali</a>
</div>

<div class="stats">
    <div class="stat s-blue"><span class="ic"><x-icon name="book" :size="22"/></span><div><small>Mata Pelajaran</small><b style="font-size:18px">{{ $jadwal->mapel->nama_mapel }}</b></div></div>
    <div class="stat s-green"><span class="ic"><x-icon name="building" :size="22"/></span><div><small>Kelas</small><b style="font-size:18px">{{ $jadwal->kelas->nama_kelas }}</b><em>{{ $jadwal->kelas->siswa->count() }} siswa</em></div></div>
    <div class="stat s-orange"><span class="ic"><x-icon name="calendar" :size="22"/></span><div><small>Hari</small><b style="font-size:18px">{{ $jadwal->hari }}</b></div></div>
    <div class="stat s-purple"><span class="ic"><x-icon name="clock" :size="22"/></span><div><small>Jam</small><b style="font-size:18px">{{ $jadwal->rentang }}</b></div></div>
</div>

<div style="margin-bottom:18px;display:flex;gap:10px;flex-wrap:wrap">
    <a class="btn btn-primary" href="{{ route('absensi.index', ['kelas' => $jadwal->id_kelas, 'mapel' => $jadwal->id_mapel, 'tanggal' => now()->toDateString()]) }}"><x-icon name="check-square" :size="18"/> Mulai Absensi Hari Ini</a>
    <a class="btn btn-ghost" href="{{ route('siswa.index', ['kelas' => $jadwal->id_kelas]) }}"><x-icon name="users" :size="18"/> Daftar Siswa</a>
</div>

<div class="card">
    <h3>Riwayat Pertemuan Terakhir</h3>
    @if($riwayat->isEmpty())
        <div class="empty"><x-icon name="clipboard" :size="34"/><div>Belum ada absensi untuk jadwal ini.</div></div>
    @else
    <div class="table-wrap"><table class="tbl">
        <thead><tr><th>Tanggal</th><th class="c">Hadir</th><th class="c">Izin</th><th class="c">Sakit</th><th class="c">Alpa</th><th class="c">Dispen</th><th class="c">Aksi</th></tr></thead>
        <tbody>
        @foreach($riwayat as $r)
            <tr>
                <td class="nowrap">{{ \Carbon\Carbon::parse($r->tanggal)->translatedFormat('l, d F Y') }}</td>
                <td class="c">{{ $r->hadir }}</td><td class="c">{{ $r->izin }}</td><td class="c">{{ $r->sakit }}</td><td class="c">{{ $r->alpa }}</td><td class="c">{{ $r->dispen }}</td>
                <td class="c"><a class="btn btn-ghost btn-sm" href="{{ route('absensi.index', ['kelas' => $jadwal->id_kelas, 'mapel' => $jadwal->id_mapel, 'tanggal' => \Carbon\Carbon::parse($r->tanggal)->toDateString()]) }}"><x-icon name="edit" :size="15"/> Lihat / Edit</a></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @endif
</div>
@endsection
