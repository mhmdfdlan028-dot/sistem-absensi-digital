@extends('layouts.app')
@section('title', 'Kelola Siswa')

@section('content')
<div class="page-head">
    <div>
        <h1>Kelola Siswa</h1>
        <div class="crumb">Admin <span>›</span> Siswa</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="{{ route('admin.siswa.template') }}" class="btn btn-ghost">Unduh Template Excel</a>
        <a href="{{ route('admin.siswa.create') }}" class="btn btn-primary">+ Tambah Siswa</a>
    </div>
</div>

@if(session('import_laporan'))
    @php($lap = session('import_laporan'))
    <div class="card" style="margin-bottom:16px">
        <h3>Laporan Import Excel</h3>
        <p style="margin-top:6px">
            Berhasil: <span class="badge badge-ok">{{ $lap['berhasil'] }}</span>
            Dilewati: <span class="badge badge-warn">{{ $lap['dilewati'] }}</span>
        </p>
        @if(!empty($lap['errors']))
            <ul style="margin:10px 0 0 18px;color:#b91c1c;font-size:13px">
                @foreach($lap['errors'] as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif

<div class="card" style="margin-bottom:16px">
    <form method="POST" action="{{ route('admin.siswa.import') }}" enctype="multipart/form-data" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        @csrf
        <label for="file_import" style="font-weight:600;font-size:14px">Import Excel/CSV:</label>
        <input class="input" type="file" id="file_import" name="file" accept=".xlsx,.xls,.csv" required style="max-width:300px">
        <button type="submit" class="btn btn-primary">Import Siswa</button>
    </form>
</div>

<div class="card" style="margin-bottom:16px">
    <form method="GET" action="{{ route('admin.siswa.index') }}" class="filters" style="display:flex;gap:10px;flex-wrap:wrap">
        <input class="input" type="text" name="cari" value="{{ $cari }}" placeholder="Cari nama atau NIS..." style="max-width:260px">
        <select class="input" name="id_kelas" style="max-width:200px">
            <option value="">-- Semua Kelas --</option>
            @foreach($kelasList as $k)
                <option value="{{ $k->id_kelas }}" @selected($kelasId == $k->id_kelas)>{{ $k->nama_kelas }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary" type="submit">Filter</button>
        @if($cari !== '' || $kelasId)
            <a href="{{ route('admin.siswa.index') }}" class="btn btn-ghost">Reset</a>
        @endif
    </form>
</div>

<div class="card">
    <form method="POST" action="{{ route('admin.siswa.pindah-massal') }}" id="formPindahMassal">
        @csrf
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:12px">
            <select class="input" name="id_kelas_tujuan" required style="max-width:220px">
                <option value="">-- Pindah Massal ke Kelas --</option>
                @foreach($kelasList as $k)
                    <option value="{{ $k->id_kelas }}">{{ $k->nama_kelas }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-ghost" onclick="return confirm('Pindahkan siswa yang dicentang ke kelas tujuan?')">Pindahkan Terpilih</button>
        </div>

        <div class="table-wrap" style="overflow-x:auto">
            <table class="tbl">
                <thead>
                    <tr>
                        <th style="width:36px"><input type="checkbox" id="pilihSemua"></th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th style="text-align:right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($siswa as $s)
                        <tr>
                            <td><input type="checkbox" name="ids[]" value="{{ $s->id_siswa }}" class="cb-siswa"></td>
                            <td>{{ $s->nis }}</td>
                            <td><b>{{ $s->nama }}</b></td>
                            <td>{{ $s->kelas?->nama_kelas ?? '-' }}</td>
                            <td style="text-align:right;white-space:nowrap">
                                <a href="{{ route('admin.siswa.edit', $s) }}" class="btn btn-ghost" style="padding:6px 10px">Ubah</a>
                                <button type="button" class="btn btn-danger" style="padding:6px 10px"
                                    onclick="hapusSiswa({{ $s->id_siswa }}, '{{ addslashes($s->nama) }}', {{ $s->absensi_count }})">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;color:var(--muted)">Tidak ada data siswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    <form method="POST" id="formHapusSiswa" style="display:none">
        @csrf @method('DELETE')
    </form>

    <div style="margin-top:14px">
        {{ $siswa->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('pilihSemua')?.addEventListener('change', function (e) {
    document.querySelectorAll('.cb-siswa').forEach(cb => cb.checked = e.target.checked);
});
function hapusSiswa(id, nama, jmlAbsensi) {
    const pesan = jmlAbsensi > 0
        ? `PERINGATAN: Siswa ${nama} memiliki ${jmlAbsensi} riwayat absensi yang akan ikut terhapus permanen! Lanjutkan hapus?`
        : `Yakin ingin menghapus siswa ${nama}?`;
    if (!confirm(pesan)) return;
    const form = document.getElementById('formHapusSiswa');
    form.action = `{{ url('admin/siswa') }}/${id}`;
    form.submit();
}
</script>
@endpush
