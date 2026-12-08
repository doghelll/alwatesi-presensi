<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Murid extends Model
{
    use HasFactory;

    protected $table = 'murid';

    protected $fillable = [
        'nis',
        'nama',
        'jenis_kelamin',
        'nomor_absen',
        'nama_wali',
        'no_hp_wali',
        'kelas_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'nomor_absen' => 'integer',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'murid_id');
    }

    protected function noHpWali(): Attribute
    {
        return Attribute::make(
            set: function (?string $value) {
                if (empty($value)) {
                    return null;
                }
                // Strip all non-digit characters
                $cleaned = preg_replace('/[^0-9]/', '', $value);
                if (str_starts_with($cleaned, '0')) {
                    $cleaned = '62'.substr($cleaned, 1);
                } elseif (! str_starts_with($cleaned, '62') && ! empty($cleaned)) {
                    $cleaned = '62'.$cleaned;
                }

                return $cleaned;
            }
        );
    }

    public function getJenisKelaminLabelAttribute(): string
    {
        return match ($this->attributes['jenis_kelamin'] ?? null) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '-',
        };
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        if (empty($this->no_hp_wali)) {
            return null;
        }

        return 'https://wa.me/'.$this->no_hp_wali;
    }
}
