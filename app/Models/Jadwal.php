<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Jadwal extends Model
{
    use HasFactory;

    protected $table = 'jadwal';

    protected $fillable = [
        'kelas_id',
        'guru_id',
        'mata_pelajaran_id',
        'tahun_ajaran_id',
        'hari',
        'jam_ke',
        'ruang',
    ];

    protected function casts(): array
    {
        return [
            'jam_ke' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Jadwal $jadwal) {
            if ($jadwal->absensi()->exists()) {
                if ($jadwal->isDirty(['kelas_id', 'hari', 'jam_ke'])) {
                    throw ValidationException::withMessages([
                        'jadwal' => 'Jadwal yang sudah memiliki data absensi tidak dapat diubah kelas, hari, atau jam pelajarannya.',
                    ]);
                }
            }
        });

        static::deleting(function (Jadwal $jadwal) {
            if ($jadwal->absensi()->exists()) {
                throw ValidationException::withMessages([
                    'jadwal' => 'Jadwal tidak dapat dihapus karena sudah memiliki data absensi.',
                ]);
            }
        });
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function jamPelajaran(): BelongsTo
    {
        return $this->belongsTo(JamPelajaran::class, 'jam_ke', 'jam_ke');
    }

    public function jadwalPengganti(): HasMany
    {
        return $this->hasMany(JadwalPengganti::class, 'jadwal_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'jadwal_id');
    }

    public function sudahDiabsen(string $tanggal): bool
    {
        return $this->absensi()->where('tanggal', $tanggal)->exists();
    }

    public function pengajarPadaTanggal(string $tanggal): Guru
    {
        $pengganti = $this->jadwalPengganti()->where('tanggal', $tanggal)->first();

        return $pengganti ? $pengganti->guruPengganti : $this->guru;
    }

    public function penggantiPadaTanggal(string $tanggal): ?JadwalPengganti
    {
        return $this->jadwalPengganti()->where('tanggal', $tanggal)->first();
    }
}
