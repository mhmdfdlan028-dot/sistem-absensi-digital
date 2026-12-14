@extends('layouts.app')
@section('title', 'Kelola Guru')

@section('content')
<div class="page-head">
    <div>
        <h1>Kelola Guru</h1>
        <div class="crumb">Admin <span>›</span> Guru</div>
    </div>
    <a href="{{ route('admin.guru.create') }}" class="btn btn-primary">+ Tambah Guru</a>
</div>

@if(session('pin_baru_tampil'))
    @php($info = session('pin_baru_tampil'))
    <div class="alert alert-ok" style="margin-bottom:16px">
        <x-icon name="lock" :size="18"/>
        <div>
            <b>PIN Baru untuk {{ $info['nama'] }} ({{ $info['email'] }}):</b>
            <code style="font-size:16px;font-weight:700;padding:2px 8px;background:#fff;border-radius:4px;margin:0 6px">{{ $info['pin'] }}</code>
            <small>(Catat sekarang, PIN ini hanya ditampilkan sekali)</small>
        </div>
    </div>
@endif

<div class="card">
    <div class="table-wrap" style="overflow-x:auto">
        <table class="tbl" id="tbl-guru" style="width:100%">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Wali Kelas</th>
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
    $('#tbl-guru').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('admin.guru.index') }}',
        order: [[0, 'asc']],
        columns: [
            { data: 'nama', name: 'nama' },
            { data: 'email', name: 'user.email', orderable: false },
            { data: 'peran', name: 'peran', orderable: false, searchable: false },
            { data: 'wali_kelas', name: 'wali_kelas', orderable: false, searchable: false },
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
