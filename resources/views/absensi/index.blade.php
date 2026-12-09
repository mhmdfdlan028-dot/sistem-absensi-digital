@extends('layouts.app')
@section('title', 'Absensi')

@section('content')
<div class="page-head">
    <div><h1>Absensi Pembelajaran</h1><div class="crumb">Dashboard <span>›</span> Absensi</div></div>
</div>

<form method="GET" action="{{ route('absensi.index') }}" class="filters card" style="padding:16px 20px">
    <div class="field"><label for="kelas">Pilih Kelas</label>
        <select class="select" id="kelas" name="kelas" required>
            <option value="">Pilih kelas</option>
            @foreach($kelasList as $k)<option value="{{ $k->id_kelas }}" @selected($kelasId == $k->id_kelas)>{{ $k->nama_kelas }}</option>@endforeach
        </select></div>
    <div class="field"><label for="mapel">Pilih Mata Pelajaran</label>
        <select class="select" id="mapel" name="mapel" required><option value="">Pilih mata pelajaran</option></select></div>
    <div class="field"><label for="tanggal">Tanggal</label>
        <input class="input" type="date" id="tanggal" name="tanggal" value="{{ $tanggal->toDateString() }}" max="{{ now()->toDateString() }}" required></div>
    <div class="actions"><button class="btn btn-primary"><x-icon name="search" :size="16"/> Tampilkan</button></div>
</form>

@if($jadwal)
    <form method="POST" action="{{ route('absensi.store') }}">
        @csrf
        <input type="hidden" name="kelas" value="{{ $jadwal->id_kelas }}">
        <input type="hidden" name="mapel" value="{{ $jadwal->id_mapel }}">
        <input type="hidden" name="tanggal" value="{{ $tanggal->toDateString() }}">

        <div class="card">
            <div class="card-head">
                <h3>{{ $jadwal->mapel->nama_mapel }} — Kelas {{ $jadwal->kelas->nama_kelas }}</h3>
                <button type="button" class="btn btn-ghost btn-sm" id="semuaHadir"><x-icon name="check" :size="15"/> Hadirkan semua</button>
            </div>
            <div class="meta-row">
                <span><b>{{ $tanggal->translatedFormat('l, d F Y') }}</b></span>
                <span>Jam pelajaran: <b>{{ $jadwal->rentang }}</b></span>
                <span>Jumlah siswa: <b>{{ $siswa->count() }}</b></span>
                <span>{{ $catatan->isNotEmpty() ? 'Mode: edit absensi yang sudah tersimpan' : 'Mode: absensi baru' }}</span>
            </div>
            @if($tanggal->isToday())
                <p class="tile-note">Absensi yang disimpan lebih dari {{ $toleransi }} menit setelah jam mulai pelajaran akan ditandai <span class="tag-telat">Terlambat</span>.</p>
            @endif

            <div class="table-wrap"><table class="tbl">
                <thead><tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th>Status</th><th>Keterangan</th><th class="c">Info</th></tr></thead>
                <tbody>
                @foreach($siswa as $i => $s)
                    @php $c = $catatan->get($s->id_siswa); $cur = old("status.{$s->id_siswa}", $c->status ?? 'hadir'); @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $s->nis }}</td>
                        <td class="nowrap">{{ $s->nama }}</td>
                        <td>
                            <div class="st-group">
                                @foreach(config('absensi.status') as $key => $label)
                                    <label><input type="radio" name="status[{{ $s->id_siswa }}]" value="{{ $key }}" @checked($cur === $key)><span>{{ $label }}</span></label>
                                @endforeach
                            </div>
                        </td>
                        <td style="min-width:180px"><input class="input" style="padding:7px 10px" type="text" name="keterangan[{{ $s->id_siswa }}]" maxlength="500" placeholder="Opsional" value="{{ old("keterangan.{$s->id_siswa}", $c->keterangan ?? '') }}"></td>
                        <td class="c nowrap">
                            @if($c && $c->keterlambatan > 0)<span class="tag-telat" title="Absensi dicatat {{ $c->keterlambatan }} menit setelah pelajaran mulai">Terlambat {{ $c->keterlambatan }}m</span>@endif
                            @if($c && $c->validator)<span class="row-note" title="Divalidasi wali kelas"><x-icon name="shield-check" :size="16"/></span>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>

            <div class="sticky-save">
                <span class="crumb">Pilih status untuk setiap siswa, lalu simpan.</span>
                <button class="btn btn-success"><x-icon name="save" :size="18"/> Simpan Absensi</button>
            </div>
        </div>
    </form>
@elseif(! $kelasId)
    <div class="card"><div class="empty"><x-icon name="check-square" :size="38"/><div>Pilih kelas, mata pelajaran, dan tanggal, lalu klik <b>Tampilkan</b>.</div></div></div>
@endif
@endsection

@push('scripts')
<script>
(function () {
  const peta = @json($mapelPerKelas);
  const kelas = document.getElementById('kelas'), mapel = document.getElementById('mapel');
  const terpilih = @json($mapelId);
  function isi() {
    const daftar = peta[kelas.value] || [];
    mapel.innerHTML = '<option value="">Pilih mata pelajaran</option>' +
      daftar.map(m => `<option value="${m.id}">${m.nama}</option>`).join('');
    if (terpilih && daftar.some(m => m.id == terpilih)) mapel.value = terpilih;
  }
  kelas.addEventListener('change', () => { isi(); });
  isi();
  const btn = document.getElementById('semuaHadir');
  btn && btn.addEventListener('click', () => document.querySelectorAll('input[type=radio][value=hadir]').forEach(r => r.checked = true));
})();
</script>
@endpush
