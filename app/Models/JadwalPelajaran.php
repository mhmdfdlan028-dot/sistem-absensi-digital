<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalPelajaran extends Model
{
    protected $table = 'jadwal_pelajaran';
    protected $primaryKey = 'id_jadwal';
    protected $fillable = ['id_mapel', 'id_kelas', 'id_guru', 'hari', 'jam_mulai', 'jam_selesai'];

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'id_mapel', 'id_mapel');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'id_guru', 'id_guru');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'id_jadwal', 'id_jadwal');
    }

    /** Jam mulai dalam format HH:MM */
    public function getMulaiAttribute(): string
    {
        return substr($this->jam_mulai, 0, 5);
    }

    public function getSelesaiAttribute(): string
    {
        return substr($this->jam_selesai, 0, 5);
    }

    public function getRentangAttribute(): string
    {
        return $this->mulai.' - '.$this->selesai;
    }
}
