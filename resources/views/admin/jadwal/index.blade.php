@extends('layouts.app')
@section('title', 'Kelola Jadwal Pelajaran')

@section('content')
<div class="page-head">
    <div>
        <h1>Kelola Jadwal Pelajaran</h1>
        <div class="crumb">Admin <span>›</span> Jadwal</div>
    </div>
    <a href="{{ route('admin.jadwal.create') }}" class="btn btn-primary">+ Tambah Jadwal</a>
</div>

<div class="card" style="margin-bottom:16px">
    <form method="GET" action="{{ route('admin.jadwal.index') }}" class="filters" style="display:flex;gap:10px;flex-wrap:wrap">
        <select class="input" name="id_kelas" style="max-width:180px">
            <option value="">-- Semua Kelas --</option>
            @foreach($kelasList as $k)
                <option value="{{ $k->id_kelas }}" @selected($kelasId == $k->id_kelas)>{{ $k->nama_kelas }}</option>
            @endforeach
        </select>
        <select class="input" name="id_guru" style="max-width:220px">
            <option value="">-- Semua Guru --</option>
            @foreach($guruList as $g)
                <option value="{{ $g->id_guru }}" @selected($guruId == $g->id_guru)>{{ $g->nama }}</option>
            @endforeach
        </select>
        <select class="input" name="hari" style="max-width:160px">
            <option value="">-- Semua Hari --</option>
            @foreach($hariList as $h)
                <option value="{{ $h }}" @selected($hari === $h)>{{ $h }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary" type="submit">Filter</button>
        @if($kelasId || $guruId || $hari)
            <a href="{{ route('admin.jadwal.index') }}" class="btn btn-ghost">Reset</a>
        @endif
    </form>
</div>

<div class="card">
    <div class="table-wrap" style="overflow-x:auto">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Hari</th>
                    <th>Jam</th>
                    <th>Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru</th>
                    <th style="text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jadwal as $j)
                    <tr>
                        <td><b>{{ $j->hari }}</b></td>
                        <td>{{ $j->rentang }}</td>
                        <td>{{ $j->kelas?->nama_kelas ?? '-' }}</td>
                        <td>{{ $j->mapel?->nama_mapel ?? '-' }}</td>
                        <td>{{ $j->guru?->nama ?? '-' }}</td>
                        <td style="text-align:right;white-space:nowrap">
                            <a href="{{ route('admin.jadwal.edit', $j) }}" class="btn btn-ghost" style="padding:6px 10px">Ubah</a>
                            <button type="button" class="btn btn-danger" style="padding:6px 10px"
                                onclick="hapusJadwal({{ $j->id_jadwal }}, {{ $j->absensi_count }})">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--muted)">Tidak ada data jadwal pelajaran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <form method="POST" id="formHapusJadwal" style="display:none">
        @csrf @method('DELETE')
    </form>

    <div style="margin-top:14px">
        {{ $jadwal->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
function hapusJadwal(id, jmlAbsensi) {
    const pesan = jmlAbsensi > 0
        ? `PERINGATAN: Jadwal ini sudah memiliki ${jmlAbsensi} data absensi yang akan ikut terhapus! Sebaiknya edit jadwal saja. Tetap lanjutkan hapus?`
        : 'Yakin ingin menghapus jadwal pelajaran ini?';
    if (!confirm(pesan)) return;
    const form = document.getElementById('formHapusJadwal');
    form.action = `{{ url('admin/jadwal') }}/${id}`;
    form.submit();
}
</script>
@endpush
