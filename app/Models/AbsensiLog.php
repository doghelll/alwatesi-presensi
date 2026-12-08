<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiLog extends Model
{
    public $timestamps = false;

    protected $table = 'absensi_log';

    protected $fillable = [
        'absensi_id',
        'status_lama',
        'status_baru',
        'catatan_lama',
        'catatan_baru',
        'diubah_oleh',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AbsensiLog $log) {
            $log->created_at = $log->created_at ?? now();
        });
    }

    public function absensi(): BelongsTo
    {
        return $this->belongsTo(Absensi::class, 'absensi_id');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'diubah_oleh');
    }
}
