<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absensi extends Model
{
    protected $table = 'absensi_pembelajaran';
    protected $primaryKey = 'id_absensi';
    protected $fillable = [
        'id_jadwal', 'id_siswa', 'tanggal', 'status', 'jam_absen',
        'keterlambatan', 'keterangan', 'validator', 'waktu_validasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'waktu_validasi' => 'datetime',
            'keterlambatan' => 'integer',
        ];
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPelajaran::class, 'id_jadwal', 'id_jadwal');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function validatorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validator', 'id_user');
    }

    public function getSudahDivalidasiAttribute(): bool
    {
        return $this->validator !== null;
    }
}
