@extends('layouts.app')
@section('title', 'Jadwal Pelajaran')

@section('content')
<div class="page-head">
    <div><h1>Jadwal Pelajaran</h1><div class="crumb">Dashboard <span>›</span> Jadwal Pelajaran</div></div>
    <span class="datepill"><x-icon name="calendar" :size="16"/> Pertemuan: {{ $tanggal->translatedFormat('l, d F Y') }}</span>
</div>

<div class="tabs">
    @foreach($hariList as $h)
        <a href="{{ route('jadwal.index', ['hari' => $h]) }}" class="{{ $h === $hari ? 'active' : '' }} {{ $h === $hariIni ? 'today' : '' }}">{{ $h }}</a>
    @endforeach
</div>

<div class="card">
    <div class="card-head"><h3>Jadwal Mengajar — {{ $hari }}</h3><small class="crumb">{{ $jadwal->count() }} jam pelajaran</small></div>
    @if($jadwal->isEmpty())
        <div class="empty"><x-icon name="calendar" :size="36"/><div>Tidak ada jadwal mengajar pada hari {{ $hari }}.</div></div>
    @else
        <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Jam</th><th>Mata Pelajaran</th><th>Kelas</th><th>Status Absensi</th><th class="c">Aksi</th></tr></thead>
            <tbody>
            @foreach($jadwal as $j)
                @php $sudah = $sudahAbsen[$j->id_jadwal] ?? 0; $masaDepan = $tanggal->isFuture(); @endphp
                <tr>
                    <td class="nowrap"><b>{{ $j->rentang }}</b></td>
                    <td>{{ $j->mapel->nama_mapel }}</td>
                    <td>{{ $j->kelas->nama_kelas }}</td>
                    <td>@if($sudah)<span class="badge b-hadir">Sudah diabsen</span>@elseif($masaDepan)<span class="badge b-izin">Belum waktunya</span>@else<span class="badge b-alpa">Belum diabsen</span>@endif</td>
                    <td class="c nowrap">
                        <a class="btn btn-ghost btn-sm" href="{{ route('jadwal.show', $j) }}">Detail</a>
                        @if($masaDepan)
                            <span class="btn btn-primary btn-sm disabled">Mulai Absensi</span>
                        @else
                            <a class="btn btn-primary btn-sm" href="{{ route('absensi.index', ['kelas' => $j->id_kelas, 'mapel' => $j->id_mapel, 'tanggal' => $tanggal->toDateString()]) }}">{{ $sudah ? 'Edit Absensi' : 'Mulai Absensi' }}</a>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    @endif
</div>
@endsection
