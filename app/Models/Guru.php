<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Guru extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'guru';

    protected $fillable = [
        'nama',
        'foto_profil',
        'username',
        'nuptk',
        'password',
        'peran',
        'status',
        'harus_ganti_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'harus_ganti_password' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function scopePengajar(Builder $query): Builder
    {
        return $query->where('peran', 'guru');
    }

    public function isGuru(): bool
    {
        return $this->peran === 'guru';
    }

    public function isPiket(): bool
    {
        return $this->peran === 'guru_piket';
    }

    public function isWaliKelas(): bool
    {
        return $this->isGuru() && $this->kelasWali()->aktif()->exists();
    }

    public function kelasWali(): HasMany
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'guru_id');
    }

    public function jadwalPengganti(): HasMany
    {
        return $this->hasMany(JadwalPengganti::class, 'guru_pengganti_id');
    }

    public function absensiDicatat(): HasMany
    {
        return $this->hasMany(Absensi::class, 'dicatat_oleh');
    }
}
