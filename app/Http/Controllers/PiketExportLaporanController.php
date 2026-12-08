<?php

namespace App\Http\Controllers;

use App\Exports\KehadiranExport;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Murid;
use App\Models\TahunAjaran;
use App\Services\LaporanKehadiran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class PiketExportLaporanController extends Controller
{
    private const PRATINJAU = 10;

    public function __construct(private LaporanKehadiran $laporan) {}

    // Tampilkan pratinjau laporan beserta filter periode, kelas, dan murid.
    public function index(Request $request): View
    {
        $filter = $this->validated($request);
        $hasil = $this->laporan->susun($filter);

        return view('piket.export-laporan', [
            'filter' => $filter,
            'hasil' => $hasil,
            'pratinjau' => $hasil['rows']->take(self::PRATINJAU),
            'daftarTahunAjaran' => TahunAjaran::query()->orderByDesc('tanggal_mulai')->get(),
            'daftarKelas' => Kelas::query()->orderBy('nama_kelas')->get(),
            'daftarMapel' => MataPelajaran::query()->orderBy('nama_mapel')->get(),
            'daftarGuru' => Guru::query()->orderBy('nama')->get(),
            'daftarMurid' => ! empty($filter['kelas_id'])
                ? Murid::query()->where('kelas_id', $filter['kelas_id'])->orderBy('nama')->get()
                : collect(),
            'statusOptions' => LaporanKehadiran::STATUS,
            'periodeAktif' => $filter['periode'] ?? (string) ($hasil['tahunAjaran']?->id ?? 'kustom'),
        ]);
    }

    // Bentuk laporan kehadiran menjadi file Excel untuk diunduh.
    public function excel(Request $request): Response
    {
        $hasil = $this->laporan->susun($this->validated($request));

        return Excel::download(
            new KehadiranExport($hasil),
            $this->namaFile($hasil['judul']).'.xlsx'
        );
    }

    // Bentuk laporan kehadiran menjadi file PDF untuk diunduh.
    public function pdf(Request $request): Response
    {
        $hasil = $this->laporan->susun($this->validated($request));

        return Pdf::loadView('piket.export-laporan-pdf', ['hasil' => $hasil])
            ->setPaper('a4', 'portrait')
            ->download($this->namaFile($hasil['judul']).'.pdf');
    }

    // Validasi dan rapikan filter yang dipakai untuk pratinjau maupun ekspor.
    /**
     * @return array{periode?: ?string, tanggal_mulai?: ?string, tanggal_selesai?: ?string, kelas_id?: ?int, murid_id?: ?int, status?: ?string}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'periode' => ['nullable', 'regex:/^(kustom|\d+)$/'],
            'tanggal_mulai' => ['required_if:periode,kustom', 'nullable', 'date'],
            'tanggal_selesai' => ['required_if:periode,kustom', 'nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'murid_id' => ['nullable', 'integer', 'exists:murid,id'],
            'mapel_id' => ['nullable', 'integer', 'exists:mapel,id'],
            'guru_id' => ['nullable', 'integer', 'exists:guru,id'],
            'status' => ['nullable', 'in:'.implode(',', LaporanKehadiran::STATUS)],
        ], [
            'tanggal_mulai.required_if' => 'Isi tanggal mulai untuk periode kustom.',
            'tanggal_selesai.required_if' => 'Isi tanggal selesai untuk periode kustom.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        return array_filter($data, fn ($v) => $v !== null && $v !== '');
    }

    // Buat nama file laporan yang aman dan menyertakan tanggal pembuatan.
    private function namaFile(string $judul): string
    {
        return 'laporan-kehadiran-'.trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($judul)), '-').'-'.now()->format('Ymd');
    }
}
