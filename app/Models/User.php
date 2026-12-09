<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';
    protected $primaryKey = 'id_user';

    protected $fillable = ['nama', 'email', 'pin', 'role'];
    protected $hidden = ['pin', 'remember_token'];

    protected function casts(): array
    {
        return ['pin' => 'hashed'];
    }

    /** Login memakai Email + PIN, jadi PIN berfungsi sebagai "password". */
    public function getAuthPassword(): string
    {
        return $this->pin;
    }

    public function getAuthPasswordName(): string
    {
        return 'pin';
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class, 'id_user', 'id_user');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isWaliKelas(): bool
    {
        return $this->role === 'wali_kelas';
    }

    public function getInisialAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->nama));
        $inisial = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $inisial .= mb_strtoupper(mb_substr($p, 0, 1));
        }
        return $inisial ?: 'G';
    }
}
