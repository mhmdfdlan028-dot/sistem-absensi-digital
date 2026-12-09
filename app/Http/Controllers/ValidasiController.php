<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Support\Akses;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ValidasiController extends Controller
{
    public function index(Request $request)
    {
        $waliIds = Akses::kelasWaliIds();
        $tampil = in_array($request->query('tampil'), ['belum', 'sudah', 'semua']) ? $request->query('tampil') : 'belum';

        $query = Absensi::with(['siswa', 'jadwal.mapel', 'jadwal.kelas'])
            ->join('jadwal_pelajaran as j', 'j.id_jadwal', '=', 'absensi_pembelajaran.id_jadwal')
            ->select('absensi_pembelajaran.*')
            ->whereIn('j.id_kelas', $waliIds ?: [0])
            ->whereIn('absensi_pembelajaran.status', config('absensi.perlu_validasi'))
            ->when($tampil === 'belum', fn ($q) => $q->whereNull('absensi_pembelajaran.validator'))
            ->when($tampil === 'sudah', fn ($q) => $q->whereNotNull('absensi_pembelajaran.validator'))
            ->orderByDesc('absensi_pembelajaran.tanggal')
            ->orderBy('absensi_pembelajaran.id_absensi');

        $data = $query->paginate(15)->withQueryString();

        return view('validasi.index', [
            'data' => $data,
            'tampil' => $tampil,
            'kelasWali' => Akses::kelasWali(),
            'jumlahBelum' => Akses::jumlahPerluValidasi(),
        ]);
    }

    public function update(Request $request, Absensi $absensi): RedirectResponse
    {
        $absensi->load('jadwal');
        abort_unless(in_array($absensi->jadwal->id_kelas, Akses::kelasWaliIds()), 403, 'Bukan kelas yang Anda walikan.');

        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(config('absensi.status')))],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $absensi->update([
            'status' => $data['status'],
            'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: null,
            'validator' => $request->user()->id_user,
            'waktu_validasi' => now(),
        ]);

        return back()->with('sukses', 'Validasi absensi '.$absensi->siswa->nama.' berhasil disimpan.');
    }
}
