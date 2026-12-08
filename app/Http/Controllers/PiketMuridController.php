<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\Murid;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PiketMuridController extends Controller
{
    private const KOLOM_IMPOR = ['nis', 'nama', 'kelas', 'jenis_kelamin', 'nomor_absen', 'nama_wali', 'no_hp_wali'];

    // Tambahkan murid ke kelas dan tentukan nomor absen jika belum diisi.
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateMurid($request);
        $kelas = Kelas::query()->with('waliKelas')->findOrFail((int) $data['kelas_id']);
        $data['nama_wali'] = $kelas->waliKelas?->nama;
        $data['nomor_absen'] = $data['nomor_absen'] ?? $this->nomorAbsenBerikutnya((int) $data['kelas_id']);

        $murid = Murid::create([...$data, 'status' => 'aktif']);

        AuditLog::catat('data_master', 'buat', "Menambahkan murid {$murid->nama} ({$murid->nis})", $murid);

        return $this->kembali('Murid berhasil ditambahkan.');
    }

    // Perbarui data murid dan sesuaikan nomor absen jika kelasnya berubah.
    public function update(Request $request, Murid $murid): RedirectResponse
    {
        $data = $this->validateMurid($request, $murid);

        if (($data['nomor_absen'] ?? null) === null) {
            $data['nomor_absen'] = (int) $data['kelas_id'] === $murid->kelas_id
                ? $murid->nomor_absen
                : $this->nomorAbsenBerikutnya((int) $data['kelas_id']);
        }

        $murid->update($data);

        AuditLog::catat('data_master', 'ubah', "Memperbarui data murid {$murid->nama} ({$murid->nis})", $murid);

        return $this->kembali('Data murid berhasil diperbarui.');
    }

    // Aktifkan atau nonaktifkan murid tanpa menghapus riwayat absensinya.
    public function toggleStatus(Murid $murid): RedirectResponse
    {
        $murid->update(['status' => $murid->status === 'aktif' ? 'nonaktif' : 'aktif']);

        AuditLog::catat('data_master', $murid->status === 'aktif' ? 'aktifkan' : 'nonaktifkan', "Mengubah status murid {$murid->nama} ({$murid->nis}) menjadi {$murid->status}", $murid);

        return $this->kembali($murid->status === 'aktif'
            ? 'Murid berhasil diaktifkan kembali.'
            : 'Murid berhasil dinonaktifkan. Riwayat absensinya tetap tersimpan.');
    }

    // Aksi massal: nonaktifkan/aktifkan banyak murid atau pindah kelas massal.
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'murid_ids' => ['required', 'array', 'min:1'],
            'murid_ids.*' => ['integer', 'exists:murid,id'],
            'aksi' => ['required', 'in:nonaktifkan,aktifkan,pindah_kelas'],
            'kelas_id_tujuan' => ['required_if:aksi,pindah_kelas', 'nullable', 'integer', 'exists:kelas,id'],
        ], [
            'murid_ids.required' => 'Pilih minimal satu murid terlebih dahulu.',
            'kelas_id_tujuan.required_if' => 'Pilih kelas tujuan untuk pindah kelas massal.',
        ]);

        $ids = $data['murid_ids'];
        $jumlah = count($ids);

        $muridList = Murid::query()->whereIn('id', $ids)->get();

        if ($data['aksi'] === 'pindah_kelas') {
            $kelasTujuan = Kelas::findOrFail($data['kelas_id_tujuan']);

            foreach ($muridList as $murid) {
                $nilaiLama = $murid->toArray();
                $murid->update(['kelas_id' => $kelasTujuan->id]);

                AuditLog::catat('data_master', 'ubah', "Memindahkan murid {$murid->nama} ke kelas {$kelasTujuan->nama_kelas}", $murid, $nilaiLama, $murid->toArray());
            }

            return $this->kembali("{$jumlah} murid berhasil dipindahkan ke kelas {$kelasTujuan->nama_kelas}.");
        }

        $statusBaru = $data['aksi'] === 'aktifkan' ? 'aktif' : 'nonaktif';

        foreach ($muridList as $murid) {
            $nilaiLama = $murid->toArray();
            $murid->update(['status' => $statusBaru]);

            AuditLog::catat('data_master', $statusBaru === 'aktif' ? 'aktifkan' : 'nonaktifkan', "Mengubah status murid {$murid->nama} menjadi {$statusBaru}", $murid, $nilaiLama, $murid->toArray());
        }

        return $this->kembali("{$jumlah} murid berhasil diubah statusnya menjadi {$statusBaru}.");
    }

    // Unduh template CSV dengan header dan satu baris contoh data murid.
    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::KOLOM_IMPOR, ';');
            fputcsv($out, ['10241', 'Contoh Nama Murid', 'X IPA 1', 'L', '1', 'Bpk. Contoh', '081234567890'], ';');
            fclose($out);
        }, 'template-impor-murid.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Impor data murid dari CSV, validasi setiap baris, lalu simpan hasil yang valid.
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'file.required' => 'Pilih file CSV yang akan diimpor.',
            'file.mimes' => 'File harus berformat CSV (simpan dari Excel lewat "Save As CSV").',
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $baris = fgets($handle);
        $baris = preg_replace('/^\xEF\xBB\xBF/', '', (string) $baris);
        $delimiter = substr_count($baris, ';') >= substr_count($baris, ',') ? ';' : ',';
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($baris, $delimiter));

        // Pastikan file memiliki semua kolom wajib sebelum membaca baris data.
        $kurang = array_diff(self::KOLOM_IMPOR, $header);
        if ($kurang !== []) {
            fclose($handle);

            return redirect()->route('piket.master', ['tab' => 'murid'])
                ->with('error', 'Kolom wajib tidak ditemukan: '.implode(', ', $kurang).'. Unduh template untuk format yang benar.');
        }

        $kelasByNama = Kelas::query()->get()->keyBy(fn (Kelas $k) => mb_strtolower($k->nama_kelas));
        $ditambah = 0;
        $diperbarui = 0;
        $galat = [];
        $nomorBaris = 1;

        while (($kolom = fgetcsv($handle, 0, $delimiter)) !== false) {
            $nomorBaris++;
            if ($kolom === [null] || count(array_filter($kolom, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach ($header as $i => $nama) {
                $row[$nama] = trim((string) ($kolom[$i] ?? ''));
            }

            $kelas = $kelasByNama->get(mb_strtolower($row['kelas']));
            $jk = match (strtolower($row['jenis_kelamin'])) {
                'l', 'laki-laki', 'laki laki' => 'L',
                'p', 'perempuan' => 'P',
                default => null,
            };

            // Validasi isi baris dan ubah jenis kelamin ke format aplikasi.
            $validator = Validator::make([
                'nis' => $row['nis'],
                'nama' => $row['nama'],
                'nama_wali' => $row['nama_wali'],
                'no_hp_wali' => $row['no_hp_wali'] ?: null,
                'nomor_absen' => $row['nomor_absen'] ?: null,
                'kelas_id' => $kelas?->id,
                'jenis_kelamin' => $jk,
            ], [
                'nis' => ['required', 'string', 'max:30'],
                'nama' => ['required', 'string', 'max:255'],
                'nama_wali' => ['required', 'string', 'max:255'],
                'no_hp_wali' => ['nullable', 'regex:/^[0-9+\-\s]{8,20}$/'],
                'nomor_absen' => ['nullable', 'integer', 'min:1', 'max:200'],
                'kelas_id' => ['required'],
                'jenis_kelamin' => ['required'],
            ], [
                'kelas_id.required' => "kelas \"{$row['kelas']}\" tidak ditemukan",
                'jenis_kelamin.required' => 'jenis kelamin harus L atau P',
                'no_hp_wali.regex' => 'nomor HP wali tidak valid',
            ]);

            if ($validator->fails()) {
                $galat[] = "Baris {$nomorBaris}: ".implode('; ', $validator->errors()->all());

                continue;
            }

            $data = $validator->validated();
            $murid = Murid::query()->where('nis', $data['nis'])->first();
            $data['nomor_absen'] = $data['nomor_absen'] ?? ($murid && $murid->kelas_id === $data['kelas_id']
                ? $murid->nomor_absen
                : $this->nomorAbsenBerikutnya((int) $data['kelas_id']));

            $bentrok = Murid::query()
                ->where('kelas_id', $data['kelas_id'])
                ->where('nomor_absen', $data['nomor_absen'])
                ->when($murid, fn ($q) => $q->where('id', '!=', $murid->id))
                ->exists();

            if ($bentrok) {
                $galat[] = "Baris {$nomorBaris}: nomor absen {$data['nomor_absen']} sudah dipakai murid lain di kelas tersebut";

                continue;
            }

            // Simpan tiap murid secara terpisah agar kegagalan satu baris tidak membatalkan yang lain.
            DB::transaction(function () use ($murid, $data, &$ditambah, &$diperbarui): void {
                if ($murid) {
                    $nilaiLama = $murid->toArray();
                    $murid->update($data);
                    $diperbarui++;

                    AuditLog::catat('data_master', 'ubah', "Memperbarui data murid {$murid->nama} ({$murid->nis})", $murid, $nilaiLama, $murid->toArray());
                } else {
                    $muridBaru = Murid::create([...$data, 'status' => 'aktif']);
                    $ditambah++;

                    AuditLog::catat('data_master', 'buat', "Menambahkan murid {$muridBaru->nama} ({$muridBaru->nis})", $muridBaru, null, $muridBaru->toArray());
                }
            });
        }
        fclose($handle);

        $ringkasan = "Impor selesai: {$ditambah} murid ditambahkan, {$diperbarui} diperbarui, ".count($galat).' baris dilewati.';
        $redirect = redirect()->route('piket.master', ['tab' => 'murid']);

        if ($galat === []) {
            return $redirect->with('success', $ringkasan);
        }

        $contoh = implode(' | ', array_slice($galat, 0, 5));
        $lebih = count($galat) > 5 ? ' (+'.(count($galat) - 5).' lainnya)' : '';

        return $redirect->with('warning', "{$ringkasan} {$contoh}{$lebih}");
    }

    // Validasi identitas, kelas, nomor absen, dan kontak wali murid.
    /**
     * @return array<string, mixed>
     */
    private function validateMurid(Request $request, ?Murid $murid = null): array
    {
        $uniqueNis = Rule::unique('murid', 'nis');
        $uniqueNomorAbsen = Rule::unique('murid', 'nomor_absen')
            ->where(fn ($query) => $query->where('kelas_id', $request->input('kelas_id')));

        if ($murid) {
            $uniqueNis->ignore($murid);
            $uniqueNomorAbsen->ignore($murid);
        }

        $kelasAktif = Rule::exists('kelas', 'id')->where(function ($query) use ($murid): void {
            $query->where('status', 'aktif');
            if ($murid) {
                $query->orWhere('id', $murid->kelas_id);
            }
        });

        return $request->validate([
            'nis' => ['required', 'string', 'max:30', $uniqueNis],
            'nama' => ['required', 'string', 'max:255'],
            'kelas_id' => ['required', 'integer', $kelasAktif],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'nomor_absen' => ['nullable', 'integer', 'min:1', 'max:200', $uniqueNomorAbsen],
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'no_hp_wali' => ['nullable', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ], [
            'nomor_absen.unique' => 'Nomor absen tersebut sudah dipakai murid lain di kelas yang sama.',
            'no_hp_wali.regex' => 'Nomor HP wali hanya boleh berisi angka (8–20 digit).',
        ]);
    }

    // Tentukan nomor absen berikutnya yang tersedia di kelas.
    private function nomorAbsenBerikutnya(int $kelasId): int
    {
        return (int) Murid::query()->where('kelas_id', $kelasId)->max('nomor_absen') + 1;
    }

    private function kembali(string $pesan): RedirectResponse
    {
        return redirect()->route('piket.master', ['tab' => 'murid'])->with('success', $pesan);
    }
}
