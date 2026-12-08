<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MataPelajaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PiketMapelController extends Controller
{
    // Tambahkan mata pelajaran baru dengan status aktif.
    public function store(Request $request): RedirectResponse
    {
        $mapel = MataPelajaran::create([...$this->validateMapel($request), 'status' => 'aktif']);

        AuditLog::catat('data_master', 'buat', "Menambahkan mata pelajaran {$mapel->nama_mapel}", $mapel, null, $mapel->toArray());

        return $this->kembali('Mata pelajaran berhasil ditambahkan.');
    }

    // Perbarui kode dan nama mata pelajaran.
    public function update(Request $request, MataPelajaran $mapel): RedirectResponse
    {
        $nilaiLama = $mapel->toArray();
        $mapel->update($this->validateMapel($request, $mapel));

        AuditLog::catat('data_master', 'ubah', "Memperbarui mata pelajaran {$mapel->nama_mapel}", $mapel, $nilaiLama, $mapel->toArray());

        return $this->kembali('Mata pelajaran berhasil diperbarui.');
    }

    // Aktifkan atau nonaktifkan mata pelajaran tanpa menghapus datanya.
    public function toggleStatus(MataPelajaran $mapel): RedirectResponse
    {
        $nilaiLama = $mapel->toArray();
        $mapel->update(['status' => $mapel->status === 'aktif' ? 'nonaktif' : 'aktif']);

        AuditLog::catat('data_master', $mapel->status === 'aktif' ? 'aktifkan' : 'nonaktifkan', "Mengubah status mata pelajaran {$mapel->nama_mapel} menjadi {$mapel->status}", $mapel, $nilaiLama, $mapel->toArray());

        return $this->kembali($mapel->status === 'aktif'
            ? 'Mata pelajaran berhasil diaktifkan kembali.'
            : 'Mata pelajaran berhasil dinonaktifkan.');
    }

    /**
     * @return array{kode_mapel: string, nama_mapel: string}
     */
    // Rapikan kode mapel lalu validasi format dan keunikannya.
    private function validateMapel(Request $request, ?MataPelajaran $mapel = null): array
    {
        $request->merge(['kode_mapel' => strtoupper(trim((string) $request->input('kode_mapel')))]);

        $unique = Rule::unique('mata_pelajaran', 'kode_mapel');
        if ($mapel) {
            $unique->ignore($mapel);
        }

        return $request->validate([
            'kode_mapel' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9\-_.]+$/', $unique],
            'nama_mapel' => ['required', 'string', 'max:255'],
        ], [
            'kode_mapel.regex' => 'Kode mapel hanya boleh huruf, angka, strip, atau titik (tanpa spasi).',
            'kode_mapel.unique' => 'Kode mapel sudah dipakai mata pelajaran lain.',
        ]);
    }

    private function kembali(string $pesan): RedirectResponse
    {
        return redirect()->route('piket.master', ['tab' => 'mapel'])->with('success', $pesan);
    }
}
