@extends('layouts.app')
@section('title', 'Kelola Mata Pelajaran')

@section('content')
<div class="page-head">
    <div>
        <h1>Kelola Mata Pelajaran</h1>
        <div class="crumb">Admin <span>›</span> Mata Pelajaran</div>
    </div>
    <a href="{{ route('admin.mapel.create') }}" class="btn btn-primary">+ Tambah Mapel</a>
</div>

<div class="card">
    <div class="table-wrap" style="overflow-x:auto">
        <table class="tbl" id="tbl-mapel" style="width:100%">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Mata Pelajaran</th>
                    <th>Jumlah Jadwal</th>
                    <th style="text-align:right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $('#tbl-mapel').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('admin.mapel.index') }}',
        order: [[1, 'asc']],
        columns: [
            { data: 'kode_mapel', name: 'kode_mapel' },
            { data: 'nama_mapel', name: 'nama_mapel' },
            { data: 'jadwal_count', name: 'jadwal_count', searchable: false },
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
});
</script>
@endpush
