<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JamPelajaran extends Model
{
    public $timestamps = false;

    protected $table = 'jam_pelajaran';

    protected $fillable = [
        'jam_ke',
        'jam_mulai',
        'jam_selesai',
    ];

    protected function casts(): array
    {
        return [
            'jam_ke' => 'integer',
        ];
    }
}
