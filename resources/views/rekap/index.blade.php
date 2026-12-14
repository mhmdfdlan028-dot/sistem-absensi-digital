@extends('layouts.app')
@section('title', 'Rekap Absensi')

@section('content')
@php
    $t = $rekap['total']; $all = max($t['semua'], 1);
    $P = fn ($n) => \App\Support\Statistik::persen($n, $all);
    $q = ['kelas' => $kelas->id_kelas, 'semester' => $semester, 'tahun_ajaran' => $tahunAjaran, 'mapel' => $mapelId, 'periode' => $periode, 'tanggal' => $tanggal];
@endphp
<div class="page-head">
    <div><h1>Rekap Absensi</h1><div class="crumb">Dashboard <span>›</span> Rekap</div></div>
    @if($bolehExport)
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="btn btn-primary" href="{{ route('rekap.excel', $q) }}"><x-icon name="sheet" :size="17"/> Export Excel</a>
    </div>
    @endif
</div>

<form method="GET" action="{{ route('rekap') }}" class="filters card" style="padding:16px 20px">
    <div class="field"><label for="kelas">Kelas</label>
        <select class="select" id="kelas" name="kelas" required>
            @foreach($kelasList as $k)<option value="{{ $k->id_kelas }}" @selected($kelas->id_kelas == $k->id_kelas)>{{ $k->nama_kelas }}</option>@endforeach
        </select></div>
    <div class="field"><label for="semester">Semester</label>
        <select class="select" id="semester" name="semester" required>
            @foreach($semesterList as $s)<option value="{{ $s }}" @selected($semester === $s)>{{ $s }}</option>@endforeach
        </select></div>
    <div class="field"><label for="tahun_ajaran">Tahun Ajaran</label>
        <select class="select" id="tahun_ajaran" name="tahun_ajaran" required>
            @foreach($tahunList as $th)<option value="{{ $th }}" @selected($tahunAjaran === $th)>{{ $th }}</option>@endforeach
        </select></div>
    <div class="field"><label for="mapel">Mata Pelajaran</label>
        <select class="select" id="mapel" name="mapel">
            <option value="">Semua mapel</option>
            @foreach($mapelList as $m)<option value="{{ $m->id_mapel }}" @selected($mapelId == $m->id_mapel)>{{ $m->nama_mapel }}</option>@endforeach
        </select></div>
    <div class="field"><label for="periode">Periode</label>
        <select class="select" id="periode" name="periode">
            <option value="semester" @selected($periode === 'semester')>Per Semester</option>
            <option value="harian" @selected($periode === 'harian')>Harian</option>
            <option value="mingguan" @selected($periode === 'mingguan')>Mingguan</option>
            <option value="bulanan" @selected($periode === 'bulanan')>Bulanan</option>
        </select></div>
    <div class="field"><label for="tanggal">Tanggal Acuan</label>
        <input class="input" type="date" id="tanggal" name="tanggal" value="{{ $tanggal }}"></div>
    <div class="actions"><button class="btn btn-primary"><x-icon name="search" :size="16"/> Tampilkan</button></div>
</form>

@if(! $ta)
    <div class="alert alert-err"><x-icon name="alert" :size="18"/> Data tahun ajaran {{ $tahunAjaran }} semester {{ $semester }} belum tersedia.</div>
@endif
@if($dibatasi)
    <p class="tile-note">Anda melihat rekap dari jadwal mengajar Anda sendiri di kelas ini. Wali kelas melihat rekap seluruh mata pelajaran.</p>
@endif

<div class="stats five">
    <div class="stat s-green"><span class="ic"><x-icon name="check" :size="22"/></span><div><small>Hadir</small><b>{{ $P($t['hadir']) }}%</b></div></div>
    <div class="stat s-blue"><span class="ic"><x-icon name="info" :size="22"/></span><div><small>Izin</small><b>{{ $P($t['izin']) }}%</b></div></div>
    <div class="stat s-red"><span class="ic"><x-icon name="x" :size="22"/></span><div><small>Sakit</small><b>{{ $P($t['sakit']) }}%</b></div></div>
    <div class="stat s-orange"><span class="ic"><x-icon name="alert" :size="22"/></span><div><small>Alpa</small><b>{{ $P($t['alpa']) }}%</b></div></div>
    <div class="stat s-purple"><span class="ic"><x-icon name="building" :size="22"/></span><div><small>Dispen</small><b>{{ $P($t['dispen']) }}%</b></div></div>
</div>

<div class="card" style="margin-bottom:18px">
    <div class="card-head"><h3>Grafik Kehadiran</h3><small class="crumb">% hadir per tanggal · terlambat: {{ $t['terlambat'] }} catatan</small></div>
    @if($rekap['perTanggal']->isEmpty())
        <div class="empty"><x-icon name="chart" :size="34"/><div>Belum ada data absensi pada filter ini.</div></div>
    @else
        <div class="chart-box" style="height:260px"><canvas id="grafikRekap"></canvas></div>
    @endif
</div>

<div class="card">
    <div class="card-head"><h3>Rekap per Siswa — {{ $kelas->nama_kelas }} · Semester {{ $semester }} {{ $tahunAjaran }}@if($mapel) · {{ $mapel->nama_mapel }}@endif</h3></div>
    <div class="table-wrap"><table class="tbl">
        <thead><tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th class="c">Hadir</th><th class="c">Izin</th><th class="c">Sakit</th><th class="c">Alpa</th><th class="c">Dispen</th><th class="c">Terlambat</th><th class="c">Total</th><th class="c">% Hadir</th></tr></thead>
        <tbody>
        @forelse($rekap['rows'] as $i => $r)
            <tr>
                <td>{{ $i + 1 }}</td><td>{{ $r['siswa']->nis }}</td><td class="nowrap">{{ $r['siswa']->nama }}</td>
                <td class="c">{{ $r['hadir'] }}</td><td class="c">{{ $r['izin'] }}</td><td class="c">{{ $r['sakit'] }}</td>
                <td class="c">{{ $r['alpa'] }}</td><td class="c">{{ $r['dispen'] }}</td><td class="c">{{ $r['terlambat'] }}</td><td class="c">{{ $r['total'] }}</td>
                <td class="c"><span class="pct {{ $r['total'] == 0 ? '' : ($r['persen'] >= 90 ? 'good' : ($r['persen'] >= 75 ? 'mid' : 'bad')) }}">{{ $r['total'] ? $r['persen'].'%' : '—' }}</span></td>
            </tr>
        @empty
            <tr><td colspan="11"><div class="empty">Tidak ada data siswa.</div></td></tr>
        @endforelse
        </tbody>
        @if($rekap['rows']->isNotEmpty())
        <tfoot><tr><td colspan="3">Total</td><td class="c">{{ $t['hadir'] }}</td><td class="c">{{ $t['izin'] }}</td><td class="c">{{ $t['sakit'] }}</td><td class="c">{{ $t['alpa'] }}</td><td class="c">{{ $t['dispen'] }}</td><td class="c">{{ $t['terlambat'] }}</td><td class="c">{{ $t['semua'] }}</td><td class="c">{{ $P($t['hadir']) }}%</td></tr></tfoot>
        @endif
    </table></div>
</div>
@endsection

@push('scripts')
@if($rekap['perTanggal']->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
const d = @json($rekap['perTanggal']);
new Chart(document.getElementById('grafikRekap'), {
  type: 'bar',
  data: {labels: Object.keys(d).map(t => { const x = new Date(t + 'T00:00:00'); return x.toLocaleDateString('id-ID', {day: '2-digit', month: 'short'}); }),
         datasets: [{label: '% Hadir', data: Object.values(d), backgroundColor: '#1d62c9', borderRadius: 4}]},
  options: {responsive: true, maintainAspectRatio: false, plugins: {legend: {display: false}},
    scales: {y: {min: 0, max: 100, grid: {color: '#eef2f8'}}, x: {grid: {display: false}, ticks: {maxRotation: 60, autoSkip: true}}}}
});
</script>
@endif
@endpush
