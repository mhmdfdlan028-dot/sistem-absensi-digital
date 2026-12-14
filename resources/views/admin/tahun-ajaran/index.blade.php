@extends('layouts.app')
@section('title', 'Kelola Tahun Ajaran')

@section('content')
<div class="page-head">
    <div>
        <h1>Kelola Tahun Ajaran</h1>
        <div class="crumb">Admin <span>›</span> Tahun Ajaran</div>
    </div>
    <a href="{{ route('admin.tahun-ajaran.create') }}" class="btn btn-primary">+ Tambah Tahun Ajaran</a>
</div>

<div class="card">
    <div class="table-wrap" style="overflow-x:auto">
        <table class="tbl" id="tbl-tahun-ajaran" style="width:100%">
            <thead>
                <tr>
                    <th>Tahun Ajaran</th>
                    <th>Semester</th>
                    <th>Rentang Tanggal</th>
                    <th>Status</th>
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
    $('#tbl-tahun-ajaran').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('admin.tahun-ajaran.index') }}',
        columns: [
            { data: 'tahun_ajaran', name: 'tahun_ajaran' },
            { data: 'semester', name: 'semester' },
            { data: 'rentang', name: 'tanggal_mulai', searchable: false },
            { data: 'status_badge', name: 'is_aktif', searchable: false },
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
