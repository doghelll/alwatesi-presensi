<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaliKelasTindakLanjut extends Model
{
    protected $fillable = [
        'absensi_id',
        'wali_kelas_id',
        'catatan',
        'ditindaklanjuti_at',
    ];

    protected function casts(): array
    {
        return [
            'ditindaklanjuti_at' => 'datetime',
        ];
    }

    public function absensi(): BelongsTo
    {
        return $this->belongsTo(Absensi::class);
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'wali_kelas_id');
    }
}
