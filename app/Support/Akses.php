<?php

namespace App\Support;

use App\Models\Absensi;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Pusat aturan hak akses data:
 *  - Guru       : kelas yang diajar + absensi dari jadwalnya sendiri
 *  - Wali kelas : fungsi guru + seluruh absensi kelas yang diwalikan (validasi)
 *  - Tamu       : hanya lihat ringkasan (read-only)
 */
class Akses
{
    public static function tamu(): bool
    {
        return ! Auth::check() && session('tamu') === true;
    }

    public static function isAdmin(): bool
    {
        return Auth::check() && Auth::user()->isAdmin();
    }

    public static function guruId(): ?int
    {
        return Auth::user()?->guru?->id_guru;
    }

    /** ID kelas yang diwalikan user saat ini. */
    public static function kelasWaliIds(): array
    {
        $guruId = self::guruId();
        if (! $guruId || ! Auth::user()->isWaliKelas()) {
            return [];
        }

        return Kelas::where('id_wali_guru', $guruId)->pluck('id_kelas')->all();
    }

    public static function kelasWali(): Collection
    {
        return Kelas::whereIn('id_kelas', self::kelasWaliIds() ?: [0])->orderBy('nama_kelas')->get();
    }

    /** ID kelas yang diajar (berdasarkan jadwal). */
    public static function kelasDiajarIds(): array
    {
        $guruId = self::guruId();
        if (! $guruId) {
            return [];
        }

        return JadwalPelajaran::where('id_guru', $guruId)->distinct()->pluck('id_kelas')->all();
    }

    /** Semua kelas yang boleh dilihat user (diajar + diwalikan; tamu/admin = semua). */
    public static function kelas(): Collection
    {
        if (self::tamu() || self::isAdmin()) {
            return Kelas::orderBy('nama_kelas')->get();
        }

        $ids = array_unique(array_merge(self::kelasDiajarIds(), self::kelasWaliIds()));

        return Kelas::whereIn('id_kelas', $ids ?: [0])->orderBy('nama_kelas')->get();
    }

    public static function kelasIds(): array
    {
        return self::kelas()->pluck('id_kelas')->all();
    }

    /**
     * Query dasar absensi yang sudah dibatasi hak akses.
     * Alias join: j = jadwal_pelajaran. Pemanggil wajib menentukan select sendiri.
     */
    public static function absensiBase(): Builder
    {
        $q = Absensi::query()
            ->join('jadwal_pelajaran as j', 'j.id_jadwal', '=', 'absensi_pembelajaran.id_jadwal');

        if (self::tamu() || self::isAdmin()) {
            return $q;
        }

        $guruId = self::guruId() ?? 0;
        $wali = self::kelasWaliIds();

        return $q->where(function ($w) use ($guruId, $wali) {
            $w->where('j.id_guru', $guruId);
            if ($wali) {
                $w->orWhereIn('j.id_kelas', $wali);
            }
        });
    }

    /** Jumlah data absensi yang menunggu validasi (untuk wali kelas). */
    public static function jumlahPerluValidasi(): int
    {
        $wali = self::kelasWaliIds();
        if (! $wali) {
            return 0;
        }

        return Absensi::query()
            ->join('jadwal_pelajaran as j', 'j.id_jadwal', '=', 'absensi_pembelajaran.id_jadwal')
            ->whereIn('j.id_kelas', $wali)
            ->whereIn('absensi_pembelajaran.status', config('absensi.perlu_validasi'))
            ->whereNull('absensi_pembelajaran.validator')
            ->count();
    }

    public static function namaHari(Carbon $tanggal): string
    {
        return config('absensi.hari')[$tanggal->dayOfWeekIso];
    }
}
