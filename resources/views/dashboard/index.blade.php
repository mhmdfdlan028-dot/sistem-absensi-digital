@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    $tamu = \App\Support\Akses::tamu();
    $adaData = $tanggalStat !== null;
    $hariIniPersis = $adaData && $tanggalStat->isSameDay($hariIni);
    $ket = $hariIniPersis ? 'Hari Ini' : ($adaData ? $tanggalStat->translatedFormat('D, d M') : '');
    $total = max($harian['total'], 1);
@endphp
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p>Selamat datang, {{ $tamu ? 'Tamu' : 'Bapak/Ibu '.auth()->user()->nama }}!</p>
    </div>
    <span class="datepill"><x-icon name="calendar" :size="16"/> {{ $hariIni->translatedFormat('l, d F Y') }}</span>
</div>

@if($perluValidasi > 0)
    <div class="alert alert-info"><x-icon name="info" :size="18"/>
        <span>Terdapat <b>{{ $perluValidasi }}</b> data absensi yang perlu divalidasi.
        <a href="{{ route('validasi.index') }}"><b>Validasi sekarang →</b></a></span></div>
@endif

<div class="stats">
    <div class="stat s-blue"><span class="ic"><x-icon name="users" :size="22"/></span>
        <div><small>Total Siswa</small><b>{{ number_format($totalSiswa) }}</b></div></div>
    <div class="stat s-green"><span class="ic"><x-icon name="check" :size="22"/></span>
        <div><small>Hadir {{ $ket }}</small><b>{{ $harian['hadir'] }}</b><em>({{ \App\Support\Statistik::persen($harian['hadir'], $total) }}%)</em></div></div>
    <div class="stat s-orange"><span class="ic"><x-icon name="info" :size="22"/></span>
        <div><small>Izin {{ $ket }}</small><b>{{ $harian['izin'] }}</b><em>({{ \App\Support\Statistik::persen($harian['izin'], $total) }}%)</em></div></div>
    <div class="stat s-red"><span class="ic"><x-icon name="x" :size="22"/></span>
        <div><small>Sakit {{ $ket }}</small><b>{{ $harian['sakit'] }}</b><em>({{ \App\Support\Statistik::persen($harian['sakit'], $total) }}%)</em></div></div>
</div>
@if($adaData && ! $hariIniPersis)
    <p class="crumb" style="margin:-6px 0 16px">Belum ada absensi hari ini — ringkasan di atas memakai data terakhir ({{ $tanggalStat->translatedFormat('l, d F Y') }}).</p>
@endif

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h3>Statistik Kehadiran</h3></div>
        @if(count($grafik['label']))
            <div class="chart-box"><canvas id="chartKehadiran"></canvas></div>
        @else
            <div class="empty"><x-icon name="chart" :size="34"/><div>Belum ada data absensi.</div></div>
        @endif
    </div>

    <div class="card">
        <div class="card-head"><h3>{{ $labelJadwal }}</h3>
            @unless($tamu)<a class="link-more" href="{{ route('jadwal.index') }}">Lihat Semua →</a>@endunless</div>
        @if($tamu)
            <div class="empty"><x-icon name="calendar" :size="34"/><div>Masuk sebagai guru untuk melihat jadwal mengajar.</div></div>
        @elseif($jadwal->isEmpty())
            <div class="empty"><x-icon name="calendar" :size="34"/><div>Tidak ada jadwal mengajar.</div></div>
        @else
            <div class="sched">
                @foreach($jadwal as $j)
                    <a class="sched-item" href="{{ route('jadwal.show', $j) }}">
                        <span class="bk"><x-icon name="book" :size="18"/></span>
                        <span><b>{{ $j->mapel->nama_mapel }}</b><small>{{ $j->rentang }} · Kelas {{ $j->kelas->nama_kelas }}</small></span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
@if(count($grafik['label']))
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
const g = @json($grafik);
const mk = (label, data, color) => ({label, data, borderColor: color, backgroundColor: color + '22', tension: .35, pointRadius: 3, pointBackgroundColor: color, fill: label === 'Hadir', borderWidth: 2});
new Chart(document.getElementById('chartKehadiran'), {
  type: 'line',
  data: {labels: g.label, datasets: [mk('Hadir', g.hadir, '#2563c9'), mk('Izin', g.izin, '#1faa59'), mk('Sakit', g.sakit, '#e5484d')]},
  options: {responsive: true, maintainAspectRatio: false, interaction: {mode: 'index', intersect: false},
    plugins: {legend: {position: 'top', align: 'end', labels: {usePointStyle: true, boxWidth: 8}}},
    scales: {y: {beginAtZero: true, grid: {color: '#eef2f8'}}, x: {grid: {display: false}}}}
});
</script>
@endif
@endpush
