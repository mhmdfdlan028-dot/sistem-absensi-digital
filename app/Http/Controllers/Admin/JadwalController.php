<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class JadwalController extends Controller
{
    private const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public function index(Request $request)
    {
        $kelasId = $request->query('id_kelas');
        $guruId = $request->query('id_guru');
        $hari = $request->query('hari');

        $jadwal = JadwalPelajaran::query()
            ->with(['kelas', 'mapel', 'guru'])
            ->withCount('absensi')
            ->when($kelasId, fn ($q) => $q->where('id_kelas', $kelasId))
            ->when($guruId, fn ($q) => $q->where('id_guru', $guruId))
            ->when($hari, fn ($q) => $q->where('hari', $hari))
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
            ->orderBy('jam_mulai')
            ->paginate(15)
            ->withQueryString();

        return view('admin.jadwal.index', [
            'jadwal' => $jadwal,
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get(),
            'guruList' => Guru::orderBy('nama')->get(),
            'hariList' => self::HARI,
            'kelasId' => $kelasId,
            'guruId' => $guruId,
            'hari' => $hari,
        ]);
    }

    public function create()
    {
        return view('admin.jadwal.form', [
            'jadwal' => new JadwalPelajaran(),
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get(),
            'mapelList' => MataPelajaran::orderBy('nama_mapel')->get(),
            'guruList' => Guru::orderBy('nama')->get(),
            'hariList' => self::HARI,
            'mode' => 'tambah',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $this->cekBentrok($data);

        JadwalPelajaran::create($data);

        return redirect()->route('admin.jadwal.index')->with('sukses', 'Jadwal pelajaran berhasil ditambahkan.');
    }

    public function edit(JadwalPelajaran $jadwal)
    {
        return view('admin.jadwal.form', [
            'jadwal' => $jadwal,
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get(),
            'mapelList' => MataPelajaran::orderBy('nama_mapel')->get(),
            'guruList' => Guru::orderBy('nama')->get(),
            'hariList' => self::HARI,
            'mode' => 'ubah',
        ]);
    }

    public function update(Request $request, JadwalPelajaran $jadwal): RedirectResponse
    {
        $data = $this->validasi($request);
        $this->cekBentrok($data, $jadwal->id_jadwal);

        $jadwal->update($data);

        return redirect()->route('admin.jadwal.index')->with('sukses', 'Jadwal pelajaran berhasil diperbarui.');
    }

    public function destroy(JadwalPelajaran $jadwal): RedirectResponse
    {
        DB::transaction(function () use ($jadwal) {
            $jadwal->absensi()->delete();
            $jadwal->delete();
        });

        return redirect()->route('admin.jadwal.index')->with('sukses', 'Jadwal pelajaran berhasil dihapus.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
            'id_mapel' => ['required', 'integer', 'exists:mata_pelajaran,id_mapel'],
            'id_guru' => ['required', 'integer', 'exists:guru,id_guru'],
            'hari' => ['required', Rule::in(self::HARI)],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
        ], [
            'id_kelas.required' => 'Kelas wajib dipilih.',
            'id_mapel.required' => 'Mata pelajaran wajib dipilih.',
            'id_guru.required' => 'Guru wajib dipilih.',
            'hari.required' => 'Hari wajib dipilih.',
            'hari.in' => 'Hari harus antara Senin sampai Sabtu.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai harus HH:MM.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai harus HH:MM.',
            'jam_selesai.after' => 'Jam selesai harus lebih besar dari jam mulai.',
        ]);

        $data['jam_mulai'] .= ':00';
        $data['jam_selesai'] .= ':00';

        return $data;
    }

    private function cekBentrok(array $data, ?int $ignoreId = null): void
    {
        $bentrokGuru = JadwalPelajaran::query()
            ->with(['guru', 'kelas', 'mapel'])
            ->where('hari', $data['hari'])
            ->where('id_guru', $data['id_guru'])
            ->where('jam_mulai', '<', $data['jam_selesai'])
            ->where('jam_selesai', '>', $data['jam_mulai'])
            ->when($ignoreId, fn ($q) => $q->where('id_jadwal', '!=', $ignoreId))
            ->first();

        if ($bentrokGuru) {
            throw ValidationException::withMessages([
                'id_guru' => "Jadwal bentrok: Guru {$bentrokGuru->guru->nama} sudah mengajar {$bentrokGuru->mapel->nama_mapel} di kelas {$bentrokGuru->kelas->nama_kelas} pada hari {$bentrokGuru->hari} pukul {$bentrokGuru->rentang}.",
            ]);
        }

        $bentrokKelas = JadwalPelajaran::query()
            ->with(['guru', 'kelas', 'mapel'])
            ->where('hari', $data['hari'])
            ->where('id_kelas', $data['id_kelas'])
            ->where('jam_mulai', '<', $data['jam_selesai'])
            ->where('jam_selesai', '>', $data['jam_mulai'])
            ->when($ignoreId, fn ($q) => $q->where('id_jadwal', '!=', $ignoreId))
            ->first();

        if ($bentrokKelas) {
            throw ValidationException::withMessages([
                'id_kelas' => "Jadwal bentrok: Kelas {$bentrokKelas->kelas->nama_kelas} sudah memiliki jadwal {$bentrokKelas->mapel->nama_mapel} ({$bentrokKelas->guru->nama}) pada hari {$bentrokKelas->hari} pukul {$bentrokKelas->rentang}.",
            ]);
        }
    }
}
