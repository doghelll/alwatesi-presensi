@php
    use App\Services\LaporanKehadiran;

    $r = $hasil['ringkasan'];
    $queryExport = request()->only(['periode', 'tanggal_mulai', 'tanggal_selesai', 'kelas_id', 'murid_id', 'mapel_id', 'guru_id', 'status']);
    $kustom = $periodeAktif === 'kustom';
    $warnaPersen = fn (?float $p) => match (true) {
        $p === null => 'background:#f1f5f9;color:#64748b;',
        $p >= 100 => 'background:#f0fdf4;color:#16a34a;',
        $p >= 90 => 'background:#f4ecf9;color:#431268;',
        $p >= 75 => 'background:#fffbeb;color:#d97706;',
        default => 'background:#fef2f2;color:#dc2626;',
    };
@endphp

<x-app-layout title="Export Laporan">
    @push('styles')
        <style>
            .ex-stat { background: #fff; border: 1px solid var(--app-card-border); border-radius: 12px; padding: 14px 18px; height: 100%; }
            .ex-stat .v { font-size: 26px; font-weight: 800; line-height: 1.1; }
            .ex-stat .l { font-size: 12px; color: #64748b; }
            .ex-th { background: #f8fafc; font-size: 11px; text-transform: uppercase; letter-spacing: .6px; color: #64748b; }
            .ex-pct { display: inline-block; min-width: 56px; text-align: center; padding: 2px 10px; border-radius: 6px; font-weight: 700; font-size: 12px; }
            .btn-export-pdf { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; font-weight: 600; border-radius: 8px; }
            .btn-export-pdf:hover { background: #dc2626; color: #fff; }
            .btn-export-xls { background: #22c55e; border: 1px solid #22c55e; color: #fff; font-weight: 600; border-radius: 8px; }
            .btn-export-xls:hover { background: #16a34a; color: #fff; }
        </style>
    @endpush

    <div class="mb-4">
        <h1 class="page-title fw-extrabold mb-1" style="font-size: 26px; color: #0f172a;">Export Laporan</h1>
        <p class="text-secondary small mb-0">Susun dan unduh rekap presensi berdasarkan periode, kelas, atau murid.</p>
    </div>

    {{-- Kartu Filter Laporan (Periode, Kelas, Murid, Status) --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('piket.export') }}" id="filterLaporan">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;border-radius:10px;background:var(--app-purple-soft);color:var(--app-purple);">
                            <i class="fa-solid fa-filter"></i>
                        </span>
                        <div>
                            <div class="fw-bold">Filter Laporan</div>
                            <div class="text-secondary small">Pilih kriteria sebelum menampilkan pratinjau.</div>
                        </div>
                    </div>
                    @if ($hasil['tahunAjaran'] && ! $kustom)
                        <span class="badge" style="background:var(--app-purple-soft);color:var(--app-purple);">{{ $hasil['tahunAjaran']->nama }}</span>
                    @endif
                </div>

                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-6 col-xl">
                        <label for="periode" class="form-label small text-secondary mb-1">Periode</label>
                        <select id="periode" name="periode" class="form-select">
                            @foreach ($daftarTahunAjaran as $ta)
                                <option value="{{ $ta->id }}" @selected($periodeAktif === (string) $ta->id)>{{ $ta->nama }}</option>
                            @endforeach
                            <option value="kustom" @selected($kustom)>Kustom (pilih tanggal)</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl">
                        <label for="kelas_id" class="form-label small text-secondary mb-1">Kelas</label>
                        <select id="kelas_id" name="kelas_id" class="form-select" onchange="document.getElementById('murid_id').value=''; this.form.submit()">
                            <option value="">Semua kelas</option>
                            @foreach ($daftarKelas as $k)
                                <option value="{{ $k->id }}" @selected((int) ($filter['kelas_id'] ?? 0) === $k->id)>{{ $k->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl">
                        <label for="murid_id" class="form-label small text-secondary mb-1">Murid</label>
                        <select id="murid_id" name="murid_id" class="form-select" @disabled($daftarMurid->isEmpty())>
                            <option value="">{{ $daftarMurid->isEmpty() ? 'Pilih kelas dulu' : 'Semua murid' }}</option>
                            @foreach ($daftarMurid as $m)
                                <option value="{{ $m->id }}" @selected((int) ($filter['murid_id'] ?? 0) === $m->id)>{{ $m->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl">
                        <label for="mapel_id" class="form-label small text-secondary mb-1">Mata Pelajaran</label>
                        <select id="mapel_id" name="mapel_id" class="form-select">
                            <option value="">Semua mapel</option>
                            @foreach ($daftarMapel as $mp)
                                <option value="{{ $mp->id }}" @selected((int) ($filter['mapel_id'] ?? 0) === $mp->id)>{{ $mp->nama_mapel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl">
                        <label for="guru_id" class="form-label small text-secondary mb-1">Guru</label>
                        <select id="guru_id" name="guru_id" class="form-select">
                            <option value="">Semua guru</option>
                            @foreach ($daftarGuru as $g)
                                <option value="{{ $g->id }}" @selected((int) ($filter['guru_id'] ?? 0) === $g->id)>{{ $g->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl">
                        <label for="status" class="form-label small text-secondary mb-1">Murid dengan status</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">Semua status</option>
                            @foreach ($statusOptions as $s)
                                <option value="{{ $s }}" @selected(($filter['status'] ?? '') === $s)>{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-xl-auto d-grid">
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-rotate me-2"></i> Tampilkan Laporan</button>
                    </div>
                </div>

                <div class="row g-3 mt-1 {{ $kustom ? '' : 'd-none' }}" id="rentangKustom">
                    <div class="col-6 col-md-3">
                        <label for="tanggal_mulai" class="form-label small text-secondary mb-1">Dari tanggal</label>
                        <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ $filter['tanggal_mulai'] ?? '' }}" class="form-control" @required($kustom)>
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="tanggal_selesai" class="form-label small text-secondary mb-1">Sampai tanggal</label>
                        <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ $filter['tanggal_selesai'] ?? '' }}" class="form-control" @required($kustom)>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3 col-xl"><div class="ex-stat"><div class="v" style="color:var(--app-purple);">{{ $r['murid'] }}</div><div class="l">Murid</div></div></div>
        <div class="col-6 col-md-3 col-xl"><div class="ex-stat"><div class="v">{{ number_format($r['pertemuan'], 0, ',', '.') }}</div><div class="l">Total pertemuan</div></div></div>
        <div class="col-6 col-md-3 col-xl"><div class="ex-stat"><div class="v" style="color:var(--status-hadir);">{{ LaporanKehadiran::formatPersen($r['persen']) }}</div><div class="l">Rata-rata hadir</div></div></div>
        <div class="col-6 col-md-3 col-xl"><div class="ex-stat"><div class="v" style="color:var(--status-sakit);">{{ $r['sakit'] }}</div><div class="l">Sakit</div></div></div>
        <div class="col-6 col-md-3 col-xl"><div class="ex-stat"><div class="v" style="color:var(--status-dispen);">{{ $r['dispen'] }}</div><div class="l">Dispen</div></div></div>
        <div class="col-6 col-md-3 col-xl"><div class="ex-stat"><div class="v" style="color:var(--status-izin);">{{ $r['izin'] }}</div><div class="l">Izin</div></div></div>
        <div class="col-6 col-md-3 col-xl"><div class="ex-stat"><div class="v" style="color:var(--status-alpha);">{{ $r['alpha'] }}</div><div class="l">Alpha</div></div></div>
    </div>

    {{-- Kartu Pratinjau Laporan, Tombol Export PDF/Excel, dan Tabel Rekap --}}
    <div class="card border-0 shadow-sm" style="overflow: hidden;">
        <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="fw-bold">Pratinjau Laporan — {{ $hasil['judul'] }}</div>
                <div class="text-secondary small">Periode {{ $hasil['periodeLabel'] }} • {{ $hasil['hariEfektif'] }} hari efektif</div>
            </div>
            {{-- Tombol Unduh Laporan (PDF & Excel) sesuai filter aktif --}}
            <div class="d-flex gap-2">
                <x-export-button type="pdf" :href="route('piket.export.pdf', $queryExport)" />
                <x-export-button type="excel" :href="route('piket.export.excel', $queryExport)" />
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-vcenter card-table mb-0">
                <thead>
                    <tr class="ex-th">
                        <th>NIS</th>
                        <th>Nama Murid</th>
                        <th class="text-end">Hadir</th>
                        <th class="text-end">Sakit</th>
                        <th class="text-end">Dispen</th>
                        <th class="text-end">Izin</th>
                        <th class="text-end">Alpha</th>
                        <th class="text-end">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pratinjau as $row)
                        <tr>
                            <td class="text-secondary">{{ $row['nis'] }}</td>
                            <td class="fw-semibold text-dark">{{ $row['nama'] }}</td>
                            <td class="text-end fw-bold">{{ $row['hadir'] }}</td>
                            <td class="text-end">{{ $row['sakit'] }}</td>
                            <td class="text-end">{{ $row['dispen'] }}</td>
                            <td class="text-end">{{ $row['izin'] }}</td>
                            <td class="text-end">{{ $row['alpha'] }}</td>
                            <td class="text-end"><span class="ex-pct" style="{{ $warnaPersen($row['persen']) }}">{{ LaporanKehadiran::formatPersen($row['persen']) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-5 text-center text-secondary">Belum ada data absensi pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer d-flex flex-column flex-md-row justify-content-between gap-2 small text-secondary">
            <span>Pratinjau {{ $pratinjau->count() }} dari {{ $hasil['rows']->count() }} murid (file unduhan memuat semua murid)</span>
            <span><i class="fa-solid fa-shield-halved me-1" style="color: var(--status-hadir);"></i> Data laporan bersifat rahasia dan hanya untuk kepentingan sekolah.</span>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="fw-bold mb-1">Ranking Alpha Terbanyak</div>
                    <div class="text-secondary small mb-3">10 murid dengan jumlah Alpha tertinggi pada filter aktif.</div>
                    @if ($hasil['rankingAlpha']->isEmpty())
                        <div class="text-secondary small py-3 text-center">Tidak ada data Alpha pada periode ini.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ex-th">#</th>
                                        <th class="ex-th">Murid</th>
                                        <th class="ex-th text-end">Alpha</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($hasil['rankingAlpha'] as $idx => $item)
                                        <tr>
                                            <td class="text-secondary small">{{ $idx + 1 }}</td>
                                            <td>
                                                <div class="fw-semibold small">{{ $item['nama'] }}</div>
                                                <div class="text-secondary" style="font-size:11px;">{{ $item['nis'] }}</div>
                                            </td>
                                            <td class="text-end fw-bold text-danger">{{ $item['alpha'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="fw-bold mb-1">Rekap per Kelas &amp; per Guru</div>
                    <div class="text-secondary small mb-3">Ringkasan kehadiran berdasarkan kelas dan guru pengajar.</div>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <div class="fw-semibold small text-secondary mb-2">Per Kelas</div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ex-th">Kelas</th>
                                            <th class="ex-th text-end">Alpha</th>
                                            <th class="ex-th text-end">Hadir</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($hasil['rekapKelas'] as $rk)
                                            <tr>
                                                <td class="small fw-semibold">{{ $rk['label'] }}</td>
                                                <td class="text-end small text-danger fw-semibold">{{ $rk['alpha'] }}</td>
                                                <td class="text-end">
                                                    <span class="ex-pct" style="{{ $warnaPersen($rk['persen']) }}">{{ LaporanKehadiran::formatPersen($rk['persen']) }}</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" class="text-secondary small text-center py-2">Belum ada data.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="fw-semibold small text-secondary mb-2">Per Guru</div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ex-th">Guru</th>
                                            <th class="ex-th text-end">Alpha</th>
                                            <th class="ex-th text-end">Hadir</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($hasil['rekapGuru'] as $rg)
                                            <tr>
                                                <td class="small fw-semibold">{{ $rg['label'] }}</td>
                                                <td class="text-end small text-danger fw-semibold">{{ $rg['alpha'] }}</td>
                                                <td class="text-end">
                                                    <span class="ex-pct" style="{{ $warnaPersen($rg['persen']) }}">{{ LaporanKehadiran::formatPersen($rg['persen']) }}</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" class="text-secondary small text-center py-2">Belum ada data.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.getElementById('periode').addEventListener('change', function () {
                const kustom = this.value === 'kustom';
                document.getElementById('rentangKustom').classList.toggle('d-none', !kustom);
                document.getElementById('tanggal_mulai').required = kustom;
                document.getElementById('tanggal_selesai').required = kustom;
            });
        </script>
    @endpush
</x-app-layout>
