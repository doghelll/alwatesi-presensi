<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'guru_id',
        'kategori',
        'aksi',
        'target_type',
        'target_id',
        'keterangan',
        'nilai_lama',
        'nilai_baru',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'nilai_lama' => 'array',
            'nilai_baru' => 'array',
        ];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public static function catat(
        string $kategori,
        string $aksi,
        string $keterangan,
        ?Model $target = null,
        array|int|null $nilaiLama = null,
        ?array $nilaiBaru = null,
        ?int $guruId = null,
    ): void {
        if (is_int($nilaiLama)) {
            $guruId = $nilaiLama;
            $nilaiLama = null;
        }

        self::query()->create([
            'guru_id' => $guruId ?? auth()->id(),
            'kategori' => $kategori,
            'aksi' => $aksi,
            'target_type' => $target ? $target::class : null,
            'target_id' => $target?->getKey(),
            'keterangan' => $keterangan,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => $nilaiBaru,
            'created_at' => now(),
        ]);
    }
}
