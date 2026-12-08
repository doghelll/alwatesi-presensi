<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Absensi extends Model
{
    use HasFactory;

    protected $table = 'absensi';

    protected $fillable = [
        'murid_id',
        'jadwal_id',
        'tanggal',
        'status',
        'catatan',
        'sudah_dihubungi',
        'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'sudah_dihubungi' => 'boolean',
        ];
    }

    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'dicatat_oleh');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AbsensiLog::class, 'absensi_id');
    }

    public function tindakLanjutWaliKelas(): HasMany
    {
        return $this->hasMany(WaliKelasTindakLanjut::class, 'absensi_id');
    }
}
