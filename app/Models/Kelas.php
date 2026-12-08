<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    use HasFactory;

    protected $table = 'kelas';

    protected $fillable = [
        'nama_kelas',
        'tingkat',
        'wali_kelas_id',
        'status',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'wali_kelas_id');
    }

    public function murid(): HasMany
    {
        return $this->hasMany(Murid::class, 'kelas_id');
    }

    public function muridAktif(): HasMany
    {
        return $this->hasMany(Murid::class, 'kelas_id')->where('status', 'aktif');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'kelas_id');
    }

    public function getJumlahMuridAttribute(): int
    {
        return $this->murid()->count();
    }

    public function getJumlahMuridAktifAttribute(): int
    {
        return $this->muridAktif()->count();
    }
}
