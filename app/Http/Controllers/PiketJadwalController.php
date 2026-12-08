<?php

namespace App\Http\Controllers;

use App\Exports\JadwalExport;
use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\JadwalPengganti;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class PiketJadwalController extends Controller
{
    private const NAMA_HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    // Export seluruh jadwal kelas aktif ke format .xlsx sesuai template referensi.
    public function export(): Response
    {
        $tahunAjaran = $this->tahunAjaranAktif();
        $namaFile = 'Jadwal-KBM-'.preg_replace('/[^A-Za-z0-9\-_]+/', '-', $tahunAjaran->nama).'.xlsx';

        return Excel::download(new JadwalExport($tahunAjaran), $namaFile);
    }

    // Tambahkan jadwal baru pada tahun ajaran yang sedang aktif.
    public function store(Request $request): RedirectResponse
    {
        $tahunAjaran = $this->tahunAjaranAktif();
        $data = $this->validateJadwal($request, $tahunAjaran);

        $jadwal = Jadwal::create([...$data, 'tahun_ajaran_id' => $tahunAjaran->id]);

        AuditLog::catat('jadwal', 'buat', "Menambahkan jadwal {$jadwal->hari} jam ke-{$jadwal->jam_ke}", $jadwal, null, $jadwal->toArray());

        return $this->selesai($jadwal, 'Jadwal berhasil ditambahkan.');
    }

    // Perbarui jadwal, tetapi pertahankan kelas/hari/jam jika absensi sudah ada.
    public function update(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $data = $this->validateJadwal($request, $jadwal->tahunAjaran, $jadwal);

        // PRD 5.5: jadwal yang sudah punya absensi mengunci kelas, hari, dan jam ke-nya.
        if ($jadwal->absensi()->exists()) {
            $data['kelas_id'] = $jadwal->kelas_id;
            $data['hari'] = $jadwal->hari;
            $data['jam_ke'] = $jadwal->jam_ke;
        }

        $nilaiLama = $jadwal->toArray();
        $jadwal->update($data);

        AuditLog::catat('jadwal', 'ubah', "Memperbarui jadwal {$jadwal->hari} jam ke-{$jadwal->jam_ke}", $jadwal, $nilaiLama, $jadwal->toArray());

        return $this->selesai($jadwal, 'Jadwal berhasil diperbarui.');
    }

    // Hapus jadwal yang belum memiliki absensi beserta data guru penggantinya.
    public function destroy(Jadwal $jadwal): RedirectResponse
    {
        if ($jadwal->absensi()->exists()) {
            return $this->kembali($jadwal)->with('error', 'Jadwal tidak dapat dihapus karena sudah memiliki data absensi.');
        }

        $kelasId = $jadwal->kelas_id;
        $guruId = $jadwal->guru_id;

        $nilaiLama = $jadwal->toArray();

        DB::transaction(function () use ($jadwal, $nilaiLama): void {
            $jadwal->jadwalPengganti()->delete();
            $jadwal->delete();

            AuditLog::catat('jadwal', 'hapus', "Menghapus jadwal {$jadwal->hari} jam ke-{$jadwal->jam_ke}", $jadwal, $nilaiLama);
        });

        $mode = request('mode') === 'guru' ? 'guru' : 'kelas';
        $target = $mode === 'guru' ? (int) (request('target') ?: $guruId) : $kelasId;

        return redirect()->route('piket.master', ['tab' => 'jadwal', 'mode' => $mode, 'target' => $target])->with('success', 'Jadwal berhasil dihapus.');
    }

    // Tetapkan guru pengganti setelah memeriksa tanggal dan bentrok jadwal.
    public function storePengganti(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'guru_pengganti_id' => [
                'required',
                'integer',
                Rule::exists('guru', 'id')->where('status', 'aktif')->where('peran', 'guru'),
                Rule::notIn([$jadwal->guru_id]),
            ],
            'alasan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.after_or_equal' => 'Tanggal guru pengganti tidak boleh sebelum hari ini.',
            'guru_pengganti_id.exists' => 'Guru pengganti harus merupakan guru pengajar yang aktif.',
            'guru_pengganti_id.not_in' => 'Guru pengganti harus berbeda dari guru pengajar tetap.',
        ]);

        $tanggal = Carbon::parse($data['tanggal']);
        $this->pastikan(
            self::NAMA_HARI[$tanggal->dayOfWeekIso] === $jadwal->hari,
            'tanggal',
            "Tanggal tersebut jatuh pada hari {$tanggal->locale('id')->dayName}, sedangkan jadwal ini hari {$jadwal->hari}."
        );
        $this->pastikan(
            ! $jadwal->jadwalPengganti()->whereDate('tanggal', $tanggal)->exists(),
            'tanggal',
            'Jadwal ini sudah memiliki guru pengganti pada tanggal tersebut. Hapus dulu pengganti yang lama.'
        );

        // PRD 5.5: pengganti tidak boleh punya jadwal sendiri yang bentrok pada jam itu.
        $punyaJadwalSendiri = Jadwal::query()
            ->where('tahun_ajaran_id', $jadwal->tahun_ajaran_id)
            ->where('guru_id', $data['guru_pengganti_id'])
            ->where('hari', $jadwal->hari)
            ->where('jam_ke', $jadwal->jam_ke)
            ->whereDoesntHave('jadwalPengganti', fn ($q) => $q->whereDate('tanggal', $tanggal))
            ->exists();
        $sudahMenggantikan = JadwalPengganti::query()
            ->whereDate('tanggal', $tanggal)
            ->where('guru_pengganti_id', $data['guru_pengganti_id'])
            ->whereHas('jadwal', fn ($q) => $q->where('hari', $jadwal->hari)->where('jam_ke', $jadwal->jam_ke))
            ->exists();
        $this->pastikan(
            ! $punyaJadwalSendiri && ! $sudahMenggantikan,
            'guru_pengganti_id',
            'Guru tersebut sudah memiliki jadwal mengajar pada hari dan jam yang sama.'
        );

        $pengganti = $jadwal->jadwalPengganti()->create($data);

        AuditLog::catat('jadwal', 'buat', "Menambahkan guru pengganti untuk jadwal {$jadwal->hari} jam ke-{$jadwal->jam_ke}", $pengganti, null, $pengganti->toArray());

        return $this->kembali($jadwal)->with('success', 'Guru pengganti berhasil disimpan untuk tanggal '.$tanggal->format('d/m/Y').'.');
    }

    // Hapus penugasan pengganti jika absensi pada tanggal tersebut belum dicatat.
    public function destroyPengganti(JadwalPengganti $pengganti): RedirectResponse
    {
        $jadwal = $pengganti->jadwal;

        if ($jadwal->absensi()->whereDate('tanggal', $pengganti->tanggal)->exists()) {
            return $this->kembali($jadwal)->with('error', 'Guru pengganti tidak dapat dihapus karena absensi pada tanggal itu sudah dicatat.');
        }

        $nilaiLama = $pengganti->toArray();
        $pengganti->delete();

        AuditLog::catat('jadwal', 'hapus', "Menghapus guru pengganti untuk jadwal {$jadwal->hari} jam ke-{$jadwal->jam_ke}", $pengganti, $nilaiLama);

        return $this->kembali($jadwal)->with('success', 'Guru pengganti berhasil dihapus.');
    }

    // Validasi data jadwal dan cegah kelas memiliki jadwal ganda pada waktu yang sama.
    /**
     * @return array{kelas_id: int, guru_id: int, mata_pelajaran_id: int, hari: string, jam_ke: int, ruang: ?string}
     */
    private function validateJadwal(Request $request, TahunAjaran $tahunAjaran, ?Jadwal $jadwal = null): array
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')->where('status', 'aktif')],
            'guru_id' => ['required', 'integer', Rule::exists('guru', 'id')->where('status', 'aktif')->where('peran', 'guru')],
            'mata_pelajaran_id' => ['required', 'integer', Rule::exists('mata_pelajaran', 'id')->where('status', 'aktif')],
            'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'jam_ke' => ['required', 'integer', 'exists:jam_pelajaran,jam_ke'],
            'ruang' => ['nullable', 'string', 'max:50'],
        ], [
            'kelas_id.required' => 'Kelas wajib dipilih.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak valid atau tidak aktif.',
            'guru_id.required' => 'Guru pengajar wajib dipilih.',
            'guru_id.exists' => 'Guru yang dipilih harus merupakan guru pengajar yang aktif.',
            'mata_pelajaran_id.required' => 'Mata pelajaran wajib dipilih.',
            'mata_pelajaran_id.exists' => 'Mata pelajaran yang dipilih tidak valid atau tidak aktif.',
            'hari.required' => 'Hari wajib dipilih.',
            'hari.in' => 'Hari yang dipilih tidak valid.',
            'jam_ke.required' => 'Jam pelajaran wajib dipilih.',
            'jam_ke.exists' => 'Jam pelajaran yang dipilih tidak valid.',
        ]);

        $kelasBentrok = Jadwal::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('kelas_id', $data['kelas_id'])
            ->where('hari', $data['hari'])
            ->where('jam_ke', $data['jam_ke'])
            ->when($jadwal, fn ($q) => $q->where('id', '!=', $jadwal->id))
            ->exists();

        // Pada jadwal terkunci, kelas/hari/jam dari form diabaikan, jadi tidak perlu dicek.
        $terkunci = $jadwal?->absensi()->exists() ?? false;
        $this->pastikan(
            $terkunci || ! $kelasBentrok,
            'jam_ke',
            'Kelas tersebut sudah memiliki jadwal pada hari dan jam yang sama di tahun ajaran ini.'
        );

        $data['jam_ke'] = (int) $data['jam_ke'];
        $data['ruang'] = ($data['ruang'] ?? '') !== '' ? $data['ruang'] : null;

        return $data;
    }

    // Ambil tahun ajaran aktif atau hentikan proses dengan pesan validasi.
    private function tahunAjaranAktif(): TahunAjaran
    {
        $tahunAjaran = TahunAjaran::query()->aktif()->first();

        if (! $tahunAjaran) {
            throw ValidationException::withMessages([
                'tahun_ajaran' => 'Belum ada tahun ajaran aktif. Aktifkan satu tahun ajaran sebelum mengatur jadwal.',
            ]);
        }

        return $tahunAjaran;
    }

    // Kembalikan galat validasi jika syarat jadwal tidak terpenuhi.
    private function pastikan(bool $kondisi, string $field, string $pesan): void
    {
        if (! $kondisi) {
            throw ValidationException::withMessages([$field => $pesan]);
        }
    }

    // Tampilkan hasil simpan dan beri peringatan jika guru memiliki jadwal bentrok.
    /**
     * Setelah simpan, bentrok guru hanya ditandai (PRD 5.5), tidak diblokir.
     */
    private function selesai(Jadwal $jadwal, string $pesan): RedirectResponse
    {
        $bentrok = Jadwal::query()
            ->where('tahun_ajaran_id', $jadwal->tahun_ajaran_id)
            ->where('guru_id', $jadwal->guru_id)
            ->where('hari', $jadwal->hari)
            ->where('jam_ke', $jadwal->jam_ke)
            ->where('id', '!=', $jadwal->id)
            ->with('kelas')
            ->first();

        $redirect = $this->kembali($jadwal);

        if ($bentrok) {
            $guru = Guru::find($jadwal->guru_id);

            return $redirect->with('warning', "{$pesan} Perhatian: {$guru->nama} bentrok dengan kelas {$bentrok->kelas->nama_kelas} pada {$jadwal->hari} jam ke-{$jadwal->jam_ke}.");
        }

        return $redirect->with('success', $pesan);
    }

    private function kembali(Jadwal $jadwal): RedirectResponse
    {
        // Kembali ke tampilan grid yang sedang dibuka (Per Kelas / Per Guru).
        $mode = request('mode') === 'guru' ? 'guru' : 'kelas';
        $target = $mode === 'guru' ? (int) (request('target') ?: $jadwal->guru_id) : $jadwal->kelas_id;

        return redirect()->route('piket.master', ['tab' => 'jadwal', 'mode' => $mode, 'target' => $target]);
    }
}
