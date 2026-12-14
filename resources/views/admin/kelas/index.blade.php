@extends('layouts.app')
@section('title', 'Kelola Kelas')

@section('content')
<div class="page-head">
    <div>
        <h1>Kelola Kelas</h1>
        <div class="crumb">Admin <span>›</span> Kelas</div>
    </div>
    <a href="{{ route('admin.kelas.create') }}" class="btn btn-primary">+ Tambah Kelas</a>
</div>

<div class="card">
    <div class="table-wrap" style="overflow-x:auto">
        <table class="tbl" id="tbl-kelas" style="width:100%">
            <thead>
                <tr>
                    <th>Nama Kelas</th>
                    <th>Tingkat</th>
                    <th>Wali Kelas</th>
                    <th>Siswa</th>
                    <th>Jadwal</th>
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
    $('#tbl-kelas').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('admin.kelas.index') }}',
        order: [[1, 'asc'], [0, 'asc']],
        columns: [
            { data: 'nama_kelas', name: 'nama_kelas' },
            { data: 'tingkat', name: 'tingkat' },
            { data: 'wali_kelas', name: 'wali_kelas', orderable: false, searchable: false },
            { data: 'siswa_count', name: 'siswa_count', searchable: false },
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
