<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 28px 32px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #17233c; }
    .head { width: 100%; border-bottom: 3px solid #0f2a5e; padding-bottom: 8px; margin-bottom: 10px; }
    .head td { vertical-align: middle; }
    h1 { font-size: 15px; margin: 0; color: #0f2a5e; }
    h2 { font-size: 11px; margin: 2px 0 0; font-weight: normal; }
    table.t { width: 100%; border-collapse: collapse; margin-top: 8px; }
    table.t th { background: #0f2a5e; color: #fff; padding: 5px 4px; font-size: 9px; border: 1px solid #0f2a5e; }
    table.t td { padding: 4px; border: 1px solid #c9d3e6; }
    table.t tr:nth-child(even) td { background: #f5f8fd; }
    .c { text-align: center; } .b { font-weight: bold; }
    .foot td { background: #e8f0fe !important; font-weight: bold; }
    .meta td { padding: 1px 8px 1px 0; }
    .ttd { margin-top: 26px; width: 100%; } .ttd td { width: 50%; text-align: center; }
</style>
</head>
<body>
<table class="head"><tr>
    <td style="width:60px">@if($logo)<img src="{{ $logo }}" width="52" height="48">@endif</td>
    <td><h1>REKAP ABSENSI PEMBELAJARAN</h1><h2>SMP Islam Miftahul Huda Megamendung - Bogor</h2>
        <div style="font-size:8.5px;color:#555">Jl. Raya Puncak Gg. Muara Kavling No.58 RT 002/004 Megamendung, Bogor</div></td>
</tr></table>

<table class="meta">
    <tr><td>Kelas</td><td>: <b>{{ $kelas->nama_kelas }}</b></td><td>Semester</td><td>: <b>{{ $semester }}</b></td></tr>
    <tr><td>Tahun Ajaran</td><td>: <b>{{ $tahunAjaran }}</b></td><td>Mata Pelajaran</td><td>: <b>{{ $mapel->nama_mapel ?? 'Semua mata pelajaran' }}</b></td></tr>
</table>

<table class="t">
    <thead><tr><th>No</th><th>NIS</th><th style="text-align:left">Nama Siswa</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alpa</th><th>Dispen</th><th>Terlambat</th><th>Total</th><th>% Hadir</th></tr></thead>
    <tbody>
    @foreach($rekap['rows'] as $i => $r)
        <tr>
            <td class="c">{{ $i + 1 }}</td><td class="c">{{ $r['siswa']->nis }}</td><td>{{ $r['siswa']->nama }}</td>
            <td class="c">{{ $r['hadir'] }}</td><td class="c">{{ $r['izin'] }}</td><td class="c">{{ $r['sakit'] }}</td><td class="c">{{ $r['alpa'] }}</td>
            <td class="c">{{ $r['dispen'] }}</td><td class="c">{{ $r['terlambat'] }}</td><td class="c">{{ $r['total'] }}</td>
            <td class="c b">{{ $r['total'] ? $r['persen'].'%' : '-' }}</td>
        </tr>
    @endforeach
    @php $t = $rekap['total']; @endphp
    <tr class="foot"><td colspan="3" class="c">TOTAL</td><td class="c">{{ $t['hadir'] }}</td><td class="c">{{ $t['izin'] }}</td><td class="c">{{ $t['sakit'] }}</td><td class="c">{{ $t['alpa'] }}</td><td class="c">{{ $t['dispen'] }}</td><td class="c">{{ $t['terlambat'] }}</td><td class="c">{{ $t['semua'] }}</td><td class="c">{{ \App\Support\Statistik::persen($t['hadir'], max($t['semua'], 1)) }}%</td></tr>
    </tbody>
</table>

<table class="ttd"><tr><td>Mengetahui,<br>Kepala Sekolah<br><br><br><br>(................................)</td><td>Bogor, {{ now()->translatedFormat('d F Y') }}<br>Wali Kelas / Guru<br><br><br><br>(................................)</td></tr></table>
<p style="font-size:8px;color:#777;margin-top:10px">Dicetak otomatis dari Sistem Absensi Pembelajaran Digital · {{ now()->translatedFormat('d F Y H:i') }}</p>
</body>
</html>
