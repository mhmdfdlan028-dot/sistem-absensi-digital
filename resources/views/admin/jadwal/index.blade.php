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
    <div class="filters" style="display:flex;gap:10px;flex-wrap:wrap">
        <select class="input" id="filter_kelas" style="max-width:180px">
            <option value="">-- Semua Kelas --</option>
            @foreach($kelasList as $k)
                <option value="{{ $k->id_kelas }}">{{ $k->nama_kelas }}</option>
            @endforeach
        </select>
        <select class="input" id="filter_guru" style="max-width:220px">
            <option value="">-- Semua Guru --</option>
            @foreach($guruList as $g)
                <option value="{{ $g->id_guru }}">{{ $g->nama }}</option>
            @endforeach
        </select>
        <select class="input" id="filter_hari" style="max-width:160px">
            <option value="">-- Semua Hari --</option>
            @foreach($hariList as $h)
                <option value="{{ $h }}">{{ $h }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="card">
    <div class="table-wrap" style="overflow-x:auto">
        <table class="tbl" id="tbl-jadwal" style="width:100%">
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
        </table>
    </div>

    <form method="POST" id="formHapusJadwal" style="display:none">
        @csrf @method('DELETE')
    </form>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const table = $('#tbl-jadwal').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('admin.jadwal.index') }}',
            data: function (d) {
                d.id_kelas = $('#filter_kelas').val();
                d.id_guru = $('#filter_guru').val();
                d.hari = $('#filter_hari').val();
            }
        },
        columns: [
            { data: 'hari', name: 'hari' },
            { data: 'jam', name: 'jam_mulai' },
            { data: 'kelas_nama', name: 'kelas.nama_kelas', orderable: false },
            { data: 'mapel_nama', name: 'mapel.nama_mapel', orderable: false },
            { data: 'guru_nama', name: 'guru.nama', orderable: false },
            { data: 'aksi', name: 'aksi', orderable: false, searchable: false, className: 'dt-right' }
        ],
        language: {
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            zeroRecords: 'Data tidak ditemukan',
            processing: 'Memuat...',
            paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
        }
    });

    $('#filter_kelas, #filter_guru, #filter_hari').on('change', function () {
        table.ajax.reload();
    });
});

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
