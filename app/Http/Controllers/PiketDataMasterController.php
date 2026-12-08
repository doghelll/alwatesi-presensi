<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Murid;
use App\Models\TahunAjaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PiketDataMasterController extends Controller
{
    private const TABS = ['kelas', 'murid', 'mapel', 'jadwal', 'tahun-ajaran'];

    private const HARI_GRID = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

    // Data master: pilih tab dan siapkan data sesuai filter untuk ditampilkan.
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'tab' => ['nullable', 'in:'.implode(',', self::TABS)],
            'q' => ['nullable', 'string', 'max:100'],
            'kelas_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
            'mode' => ['nullable', 'in:kelas,guru'],
            'target' => ['nullable', 'integer'],
        ]);

        $tab = $filters['tab'] ?? 'kelas';
        $search = trim($filters['q'] ?? '');
        $tahunAjaranAktif = TahunAjaran::query()->aktif()->first();

        $data = [
            'tab' => $tab,
            'search' => $search,
            'jumlahKelasAktif' => Kelas::query()->aktif()->count(),
            'jumlahMuridAktif' => Murid::query()->aktif()->count(),
            'jumlahMapelAktif' => MataPelajaran::query()->aktif()->count(),
            'jumlahTahunAjaran' => TahunAjaran::query()->count(),
            'jumlahJadwal' => $tahunAjaranAktif
                ? Jadwal::query()->where('tahun_ajaran_id', $tahunAjaranAktif->id)->count()
                : 0,
            'tahunAjaranAktif' => $tahunAjaranAktif,
        ];

        return view('piket.data-master', $data + match ($tab) {
            'murid' => $this->dataMurid($filters, $search),
            'mapel' => $this->dataMapel($search),
            'jadwal' => $this->dataJadwal($filters, $tahunAjaranAktif),
            'tahun-ajaran' => $this->dataTahunAjaran(),
            default => $this->dataKelas($search),
        });
    }

    // Ambil daftar tahun ajaran untuk tab pengelolaan periode.
    /**
     * @return array{daftarTahunAjaran: Collection<int, TahunAjaran>}
     */
    private function dataTahunAjaran(): array
    {
        return [
            'daftarTahunAjaran' => TahunAjaran::query()
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id')
                ->get(),
        ];
    }

    // Siapkan daftar kelas, wali kelas, dan jumlah murid untuk tab kelas.
    /**
     * @return array<string, mixed>
     */
    private function dataKelas(string $search): array
    {
        $kelasQuery = Kelas::query()
            ->with('waliKelas')
            ->withCount('muridAktif');

        if ($search !== '') {
            $kelasQuery->where(function (Builder $query) use ($search): void {
                $query->where('nama_kelas', 'like', "%{$search}%")
                    ->orWhereHas('waliKelas', fn (Builder $waliQuery) => $waliQuery->where('nama', 'like', "%{$search}%"));
            });
        }

        return [
            'daftarKelas' => $kelasQuery->orderBy('nama_kelas')->paginate(10)->withQueryString(),
            'daftarWaliKelas' => Guru::query()->aktif()->pengajar()->orderBy('nama')->get(),
        ];
    }

    // Siapkan daftar murid berdasarkan pencarian, kelas, dan status.
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function dataMurid(array $filters, string $search): array
    {
        $kelasId = $filters['kelas_id'] ?? null;
        $status = $filters['status'] ?? null;

        $query = Murid::query()
            ->with('kelas')
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $inner) use ($search): void {
                $inner->where('nama', 'like', "%{$search}%")->orWhere('nis', 'like', "%{$search}%");
            }))
            ->when($kelasId, fn (Builder $q) => $q->where('kelas_id', $kelasId))
            ->when($status, fn (Builder $q) => $q->where('status', $status));

        $kelasTerpilih = $kelasId ? Kelas::query()->find($kelasId) : null;

        return [
            'daftarMurid' => $query->orderBy('nama')->paginate(10)->withQueryString(),
            'totalMuridTersaring' => (clone $query)->count(),
            'kelasId' => $kelasId,
            'statusFilter' => $status,
            'kelasTerpilih' => $kelasTerpilih,
            'daftarKelasPilihan' => Kelas::query()->orderBy('nama_kelas')->get(),
        ];
    }

    // Siapkan daftar mata pelajaran dengan pencarian kode atau nama.
    /**
     * @return array<string, mixed>
     */
    private function dataMapel(string $search): array
    {
        $query = MataPelajaran::query()
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $inner) use ($search): void {
                $inner->where('kode_mapel', 'like', "%{$search}%")->orWhere('nama_mapel', 'like', "%{$search}%");
            }));

        return [
            'daftarMapel' => $query->orderBy('kode_mapel')->paginate(10)->withQueryString(),
        ];
    }

    // Susun grid jadwal kelas/guru beserta informasi bentrok dan guru pengganti.
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function dataJadwal(array $filters, ?TahunAjaran $tahunAjaran): array
    {
        $mode = $filters['mode'] ?? 'kelas';
        $daftarKelas = Kelas::query()->aktif()->orderBy('nama_kelas')->get();
        $daftarGuru = Guru::query()->aktif()->pengajar()->orderBy('nama')->get();
        $daftarMapel = MataPelajaran::query()->aktif()->orderBy('nama_mapel')->get();
        $daftarJam = JamPelajaran::query()->orderBy('jam_ke')->get();

        $pilihan = $mode === 'guru' ? $daftarGuru : $daftarKelas;
        $targetId = (int) ($filters['target'] ?? 0);
        if (! $pilihan->contains('id', $targetId)) {
            $targetId = (int) ($pilihan->first()->id ?? 0);
        }

        $grid = [];
        $adaBentrok = false;
        $daftarPengganti = collect();
        $hariGrid = self::HARI_GRID;

        if ($tahunAjaran && $targetId) {
            $bentrokKeys = Jadwal::query()
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->selectRaw('guru_id, hari, jam_ke')
                ->groupBy('guru_id', 'hari', 'jam_ke')
                ->havingRaw('COUNT(*) > 1')
                ->get()
                ->map(fn (Jadwal $j) => "{$j->guru_id}|{$j->hari}|{$j->jam_ke}")
                ->flip();

            $jadwalTarget = Jadwal::query()
                ->with(['kelas', 'guru', 'mataPelajaran', 'jadwalPengganti.guruPengganti'])
                ->withCount('absensi')
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->where($mode === 'guru' ? 'guru_id' : 'kelas_id', $targetId)
                ->get();

            foreach ($jadwalTarget as $jadwal) {
                $jadwal->bentrok = $bentrokKeys->has("{$jadwal->guru_id}|{$jadwal->hari}|{$jadwal->jam_ke}");
                $adaBentrok = $adaBentrok || $jadwal->bentrok;
                $grid[$jadwal->hari][$jadwal->jam_ke][] = $jadwal;
            }

            if ($jadwalTarget->contains('hari', 'Sabtu')) {
                $hariGrid[] = 'Sabtu';
            }

            $daftarPengganti = $jadwalTarget
                ->flatMap(fn (Jadwal $j) => $j->jadwalPengganti->map(fn ($p) => $p->setRelation('jadwal', $j)))
                ->filter(fn ($p) => $p->tanggal->gte(today()))
                ->sortBy('tanggal')
                ->values();
        }

        return [
            'mode' => $mode,
            'targetId' => $targetId,
            'pilihanTarget' => $pilihan,
            'grid' => $grid,
            'hariGrid' => $hariGrid,
            'daftarJam' => $daftarJam,
            'adaBentrok' => $adaBentrok,
            'daftarPengganti' => $daftarPengganti,
            'daftarKelasAktif' => $daftarKelas,
            'daftarGuruAktif' => $daftarGuru,
            'daftarMapelAktif' => $daftarMapel,
        ];
    }

    // Tambahkan kelas baru dengan status aktif.
    public function storeKelas(Request $request): RedirectResponse
    {
        $data = $this->validateKelas($request);

        $kelas = Kelas::create([...$data, 'status' => 'aktif']);

        AuditLog::catat('data_master', 'buat', "Menambahkan kelas {$kelas->nama_kelas}", $kelas, null, $kelas->toArray());

        return redirect()
            ->route('piket.master', ['tab' => 'kelas'])
            ->with('success', 'Kelas berhasil ditambahkan.');
    }

    // Perbarui data kelas yang dipilih.
    public function updateKelas(Request $request, Kelas $kelas): RedirectResponse
    {
        $nilaiLama = $kelas->toArray();
        $kelas->update($this->validateKelas($request, $kelas));

        AuditLog::catat('data_master', 'ubah', "Memperbarui data kelas {$kelas->nama_kelas}", $kelas, $nilaiLama, $kelas->toArray());

        return redirect()
            ->route('piket.master', ['tab' => 'kelas'])
            ->with('success', 'Data kelas berhasil diperbarui.');
    }

    // Aktifkan atau nonaktifkan kelas tanpa menghapus datanya.
    public function toggleKelasStatus(Kelas $kelas): RedirectResponse
    {
        $nilaiLama = $kelas->toArray();
        $kelas->update([
            'status' => $kelas->status === 'aktif' ? 'nonaktif' : 'aktif',
        ]);

        AuditLog::catat('data_master', $kelas->status === 'aktif' ? 'aktifkan' : 'nonaktifkan', "Mengubah status kelas {$kelas->nama_kelas} menjadi {$kelas->status}", $kelas, $nilaiLama, $kelas->toArray());

        $message = $kelas->status === 'aktif'
            ? 'Kelas berhasil diaktifkan kembali.'
            : 'Kelas berhasil dinonaktifkan.';

        return redirect()
            ->route('piket.master', ['tab' => 'kelas'])
            ->with('success', $message);
    }

    // Tambahkan periode tahun ajaran baru sebagai periode nonaktif.
    public function storeTahunAjaran(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique('tahun_ajaran', 'nama')],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'nama.unique' => 'Nama tahun ajaran tersebut sudah digunakan.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
        ]);

        $ta = TahunAjaran::create([...$data, 'aktif' => false]);

        AuditLog::catat('data_master', 'buat', "Menambahkan tahun ajaran {$ta->nama}", $ta, null, $ta->toArray());

        return redirect()
            ->route('piket.master', ['tab' => 'tahun-ajaran'])
            ->with('success', 'Tahun ajaran berhasil ditambahkan. Aktifkan periode tersebut untuk mulai menggunakannya.');
    }

    // Aktifkan tahun ajaran secara aman melalui transaksi database.
    public function activateTahunAjaran(TahunAjaran $tahunAjaran): RedirectResponse
    {
        $nilaiLama = $tahunAjaran->toArray();

        DB::transaction(function () use ($tahunAjaran): void {
            TahunAjaran::aktifkan($tahunAjaran->id);
        });

        $tahunAjaran->refresh();

        AuditLog::catat('data_master', 'aktifkan', "Mengaktifkan tahun ajaran {$tahunAjaran->nama}", $tahunAjaran, $nilaiLama, $tahunAjaran->toArray());

        return redirect()
            ->route('piket.master', ['tab' => 'tahun-ajaran'])
            ->with('success', "Tahun ajaran {$tahunAjaran->nama} berhasil diaktifkan.");
    }

    // Validasi nama kelas, tingkat, dan wali kelas yang dipilih.
    /**
     * @return array{nama_kelas: string, tingkat: string, wali_kelas_id: int|string|null}
     */
    private function validateKelas(Request $request, ?Kelas $kelas = null): array
    {
        $uniqueNamaKelas = Rule::unique('kelas', 'nama_kelas');
        if ($kelas) {
            $uniqueNamaKelas->ignore($kelas);
        }

        return $request->validate([
            'nama_kelas' => [
                'required',
                'string',
                'max:255',
                $uniqueNamaKelas,
            ],
            'tingkat' => ['required', 'string', 'max:10', 'in:10,11,12'],
            'wali_kelas_id' => [
                'nullable',
                'integer',
                Rule::exists('guru', 'id')->where(fn (QueryBuilder $query) => $query
                    ->where('status', 'aktif')
                    ->where('peran', 'guru')),
            ],
        ]);
    }
}
