@extends('layouts.app')
@section('title', 'Dashboard Admin')

@section('content')
<div class="page-head">
    <div>
        <h1>Dashboard Admin</h1>
        <div class="crumb">Ringkasan Data Sekolah</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="{{ route('admin.guru.create') }}" class="btn btn-primary">+ Tambah Guru</a>
        <a href="{{ route('admin.kelas.create') }}" class="btn btn-ghost">+ Tambah Kelas</a>
        <a href="{{ route('admin.siswa.create') }}" class="btn btn-ghost">+ Tambah Siswa</a>
    </div>
</div>

@if(! $tahunAktif)
    <div class="alert alert-err" style="margin-bottom:12px">
        <x-icon name="alert" :size="18"/>
        <div>
            <b>Peringatan:</b> Belum ada tahun ajaran aktif.
            <a href="{{ route('admin.tahun-ajaran.index') }}" style="text-decoration:underline;margin-left:6px">Kelola Tahun Ajaran</a>
        </div>
    </div>
@endif

@if($kelasTanpaWali->isNotEmpty())
    <div class="alert alert-err" style="margin-bottom:12px">
        <x-icon name="alert" :size="18"/>
        <div>
            <b>Kelas tanpa wali kelas ({{ $kelasTanpaWali->count() }}):</b>
            {{ $kelasTanpaWali->pluck('nama_kelas')->join(', ') }}.
            <a href="{{ route('admin.kelas.index') }}" style="text-decoration:underline;margin-left:6px">Kelola Kelas</a>
        </div>
    </div>
@endif

@if($kelasTanpaSiswa->isNotEmpty())
    <div class="alert alert-err" style="margin-bottom:12px">
        <x-icon name="alert" :size="18"/>
        <div>
            <b>Kelas tanpa siswa ({{ $kelasTanpaSiswa->count() }}):</b>
            {{ $kelasTanpaSiswa->pluck('nama_kelas')->join(', ') }}.
            <a href="{{ route('admin.siswa.index') }}" style="text-decoration:underline;margin-left:6px">Kelola Siswa</a>
        </div>
    </div>
@endif

@if($kelasTanpaJadwal->isNotEmpty())
    <div class="alert alert-err" style="margin-bottom:12px">
        <x-icon name="alert" :size="18"/>
        <div>
            <b>Kelas tanpa jadwal ({{ $kelasTanpaJadwal->count() }}):</b>
            {{ $kelasTanpaJadwal->pluck('nama_kelas')->join(', ') }}.
            <a href="{{ route('admin.jadwal.index') }}" style="text-decoration:underline;margin-left:6px">Kelola Jadwal</a>
        </div>
    </div>
@endif

@if($guruTanpaJadwal->isNotEmpty())
    <div class="alert alert-err" style="margin-bottom:16px">
        <x-icon name="alert" :size="18"/>
        <div>
            <b>Guru tanpa jadwal ({{ $guruTanpaJadwal->count() }}):</b>
            {{ $guruTanpaJadwal->pluck('nama')->join(', ') }}.
            <a href="{{ route('admin.jadwal.index') }}" style="text-decoration:underline;margin-left:6px">Kelola Jadwal</a>
        </div>
    </div>
@endif

<div class="stats" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:20px">
    <div class="card">
        <div class="crumb">Jumlah Guru</div>
        <div style="font-size:28px;font-weight:700;margin-top:4px">{{ $jumlahGuru }}</div>
    </div>
    <div class="card">
        <div class="crumb">Jumlah Kelas</div>
        <div style="font-size:28px;font-weight:700;margin-top:4px">{{ $jumlahKelas }}</div>
    </div>
    <div class="card">
        <div class="crumb">Jumlah Siswa</div>
        <div style="font-size:28px;font-weight:700;margin-top:4px">{{ $jumlahSiswa }}</div>
    </div>
    <div class="card">
        <div class="crumb">Mata Pelajaran</div>
        <div style="font-size:28px;font-weight:700;margin-top:4px">{{ $jumlahMapel }}</div>
    </div>
</div>

<div class="card" style="margin-bottom:20px">
    <h3>Tahun Ajaran Aktif</h3>
    @if($tahunAktif)
        <p style="margin-top:8px">
            <b>{{ $tahunAktif->tahun_ajaran }}</b> — Semester <b>{{ $tahunAktif->semester }}</b>
            <span class="badge badge-ok" style="margin-left:8px">Aktif</span>
            <span class="crumb" style="margin-left:8px">({{ $tahunAktif->tanggal_mulai->format('d/m/Y') }} – {{ $tahunAktif->tanggal_selesai->format('d/m/Y') }})</span>
        </p>
    @else
        <p class="crumb" style="margin-top:8px">Belum ada tahun ajaran aktif.</p>
    @endif
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px">
        <div>
            <h3>Monitoring Pengisian Absensi ({{ $hari }}, {{ $tanggal->format('d/m/Y') }})</h3>
            <div style="display:flex;gap:8px;margin-top:6px;flex-wrap:wrap">
                <span class="badge badge-ok">Sudah Diisi: {{ $sudahDiisi }}</span>
                <span class="badge badge-warn">Belum Diisi: {{ $belumDiisi }}</span>
            </div>
        </div>
        <form method="GET" action="{{ route('admin.dashboard') }}" style="display:flex;gap:8px;align-items:center">
            <input class="input" type="date" name="tanggal" value="{{ $tanggal->format('Y-m-d') }}" style="width:auto">
            <button type="submit" class="btn btn-ghost">Lihat</button>
        </form>
    </div>

    <div class="table-wrap" style="overflow-x:auto">
        <table class="tbl" id="tbl-monitoring" style="width:100%">
            <thead>
                <tr>
                    <th>Jam</th>
                    <th>Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jadwalHariIni as $j)
                    <tr>
                        <td>{{ $j->rentang }}</td>
                        <td><b>{{ $j->kelas?->nama_kelas ?? '-' }}</b></td>
                        <td>{{ $j->mapel?->nama_mapel ?? '-' }}</td>
                        <td>{{ $j->guru?->nama ?? '-' }}</td>
                        <td>
                            @if($j->absensi_hari_ini_count > 0)
                                <span class="badge badge-ok">Sudah Diisi ({{ $j->absensi_hari_ini_count }})</span>
                            @else
                                <span class="badge badge-warn">Belum Diisi</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center;color:var(--muted)">Tidak ada jadwal pelajaran pada hari {{ $hari }}.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $('#tbl-monitoring').DataTable({
        language: {
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            zeroRecords: 'Data tidak ditemukan',
            paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
        }
    });
});
</script>
@endpush
