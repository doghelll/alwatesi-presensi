<x-app-layout title="Riwayat per Murid">
    @push('styles')
        <style>
            @media print {
                .navbar,
                .no-print,
                .page-footer {
                    display: none !important;
                }

                .page-wrapper,
                .page-body,
                body {
                    background: #ffffff !important;
                }

                .card {
                    break-inside: avoid;
                    box-shadow: none !important;
                }

                #riwayat-printable {
                    display: block !important;
                }
            }
        </style>
    @endpush

    <div id="riwayat-printable">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
            <div>
                <h1 class="page-title fw-extrabold mb-1" style="font-size: 26px; color: #0f172a;">
                    Riwayat per Murid
                </h1>
                <p class="text-secondary small mb-0">
                    Telusuri catatan presensi murid berdasarkan nama atau NIS.
                </p>
            </div>

            @if ($selectedStudent)
                <button type="button" class="btn btn-outline-purple no-print" onclick="window.print()">
                    <i class="fa-solid fa-print me-2"></i> Cetak Riwayat
                </button>
            @endif
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('piket.riwayat') }}" class="row g-3 align-items-end">
                    <div class="col-12 col-lg-5">
                        <label for="q" class="form-label small fw-semibold">Cari murid</label>
                        <div class="input-icon">
                            <span class="input-icon-addon">
                                <i class="fa-solid fa-magnifying-glass text-muted"></i>
                            </span>
                            <input id="q"
                                   type="search"
                                   name="q"
                                   value="{{ $search }}"
                                   class="form-control"
                                   placeholder="Cari nama atau NIS murid...">
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="kelas_id" class="form-label small fw-semibold">Kelas</label>
                        <select id="kelas_id" name="kelas_id" class="form-select">
                            <option value="">Semua kelas</option>
                            @foreach ($daftarKelas as $kelas)
                                <option value="{{ $kelas->id }}" @selected((string) $kelasId === (string) $kelas->id)>
                                    {{ $kelas->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="tahun_ajaran_id" class="form-label small fw-semibold">Semester / Tahun Ajaran</label>
                        <select id="tahun_ajaran_id" name="tahun_ajaran_id" class="form-select">
                            <option value="" @selected(! $selectedTahunAjaran)>Semua periode</option>
                            @foreach ($tahunAjaranList as $tahunAjaran)
                                <option value="{{ $tahunAjaran->id }}" @selected($selectedTahunAjaran?->id === $tahunAjaran->id)>
                                    {{ $tahunAjaran->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-lg-1 d-grid">
                        <button type="submit" class="btn btn-primary px-4" aria-label="Cari murid">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if ($muridList && ! $selectedStudent)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div>
                        <h2 class="h3 mb-1">{{ $search !== '' || $kelasId ? 'Hasil pencarian' : 'Daftar Murid' }}</h2>
                        <p class="text-secondary small mb-0">
                            @if ($search !== '')
                                Kata kunci: “{{ $search }}”
                            @elseif ($kelasId)
                                Murid kelas {{ $daftarKelas->firstWhere('id', (int) $kelasId)?->nama_kelas }}.
                            @else
                                Pilih murid untuk melihat ringkasan dan riwayat presensi.
                            @endif
                        </p>
                    </div>
                    <span class="badge bg-purple-lt">{{ $muridList->total() }} murid</span>
                </div>

                @if ($muridList->isNotEmpty())
                    <div class="list-group list-group-flush">
                        @foreach ($muridList as $murid)
                            <a href="{{ route('piket.riwayat', array_filter([
                                    'q' => $search,
                                    'kelas_id' => $kelasId,
                                    'tahun_ajaran_id' => request()->query('tahun_ajaran_id', $selectedTahunAjaran?->id),
                                    'murid_id' => $murid->id,
                                ], fn ($value) => $value !== null && $value !== '')) }}"
                               class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-3 py-3">
                                <div>
                                    <div class="fw-semibold text-dark">{{ $murid->nama }}</div>
                                    <div class="small text-secondary">NIS {{ $murid->nis }}</div>
                                    <div class="small text-secondary">
                                        Wali Kelas: {{ $murid->kelas->waliKelas->nama ?? 'Belum ditentukan' }}
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="small text-secondary">{{ $murid->kelas->nama_kelas ?? 'Kelas tidak tersedia' }}</span>
                                    <i class="fa-solid fa-chevron-right small text-muted"></i>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="card-body text-center py-4 text-secondary">
                        Murid tidak ditemukan pada kriteria tersebut.
                    </div>
                @endif

                @if ($muridList->hasPages())
                    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
                        <span class="text-secondary small">
                            Menampilkan {{ $muridList->firstItem() }}–{{ $muridList->lastItem() }} dari {{ $muridList->total() }} murid
                        </span>
                        {{ $muridList->links() }}
                    </div>
                @endif
            </div>
        @endif

        @if ($selectedStudent)
            <div class="mb-4">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="d-flex align-items-center justify-content-center rounded-circle fw-bold"
                                 style="width: 58px; height: 58px; background: #f3e8ff; color: var(--app-purple); font-size: 18px;">
                                {{ strtoupper(substr($selectedStudent->nama, 0, 2)) }}
                            </div>
                            <div>
                                <h2 class="h3 fw-bold mb-1">{{ $selectedStudent->nama }}</h2>
                                <div class="small text-secondary">NIS {{ $selectedStudent->nis }}</div>
                                <div class="small text-secondary">{{ $selectedStudent->kelas->nama_kelas ?? 'Kelas tidak tersedia' }}</div>
                                <div class="small text-secondary">
                                    Wali Kelas: {{ $selectedStudent->kelas->waliKelas->nama ?? 'Belum ditentukan' }}
                                </div>
                            </div>
                        </div>
                        @if ($selectedStudent->whatsapp_url)
                            <a href="{{ $selectedStudent->whatsapp_url }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-sm btn-outline-purple align-self-sm-center">
                                <i class="fa-brands fa-whatsapp me-1"></i> Hubungi Wali
                            </a>
                        @else
                            <span class="small text-secondary">Nomor wali belum tersedia</span>
                        @endif
                    </div>
                </div>

                <div class="row row-cols-2 row-cols-sm-3 row-cols-xl-6 g-3">
                    <div class="col">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body py-3">
                                <div class="small text-secondary mb-2">Tingkat Kehadiran</div>
                                <div class="fw-bold text-success text-nowrap" style="font-size: 28px;">{{ $persentaseFormatted }}</div>
                                <div class="small text-secondary">{{ $selectedTahunAjaran->nama ?? 'Semua periode' }}</div>
                            </div>
                        </div>
                    </div>

                    @foreach ($summaryCounts as $namaStatus => $jumlah)
                        @php
                            $statusColor = match ($namaStatus) {
                                'Hadir' => '#22c55e',
                                'Sakit' => '#3b82f6',
                                'Izin' => '#f59e0b',
                                'Dispen' => '#14b8a6',
                                default => '#ef4444',
                            };
                        @endphp
                        <div class="col">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body py-3">
                                    <div class="small text-secondary mb-2">{{ $namaStatus }}</div>
                                    <div class="fw-bold text-nowrap" style="font-size: 28px; color: {{ $statusColor }};">{{ $jumlah }}</div>
                                    <div class="small text-secondary">Pertemuan</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card border-0 shadow-sm" style="overflow: hidden;">
                <div class="card-header d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                    <div>
                        <h2 class="h3 mb-1">Riwayat Kehadiran</h2>
                        <p class="text-secondary small mb-0">
                            {{ $selectedTahunAjaran->nama ?? 'Semua periode' }} · {{ $totalPertemuan }} catatan kehadiran
                        </p>
                    </div>

                    <form method="GET" action="{{ route('piket.riwayat') }}" class="no-print">
                        <input type="hidden" name="murid_id" value="{{ $selectedStudent->id }}">
                        @if ($search !== '')
                            <input type="hidden" name="q" value="{{ $search }}">
                        @endif
                        @if ($kelasId)
                            <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                        @endif
                        @if (request()->query('tahun_ajaran_id', $selectedTahunAjaran?->id) !== null)
                            <input type="hidden" name="tahun_ajaran_id" value="{{ request()->query('tahun_ajaran_id', $selectedTahunAjaran?->id) }}">
                        @endif
                        <label for="status" class="visually-hidden">Tampilkan status</label>
                        <select id="status" name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua status</option>
                            @foreach ($statusOptions as $statusOption)
                                <option value="{{ $statusOption }}" @selected($status === $statusOption)>
                                    {{ $statusOption }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter table-hover card-table mb-0">
                        <thead>
                            <tr style="background-color: #f8fafc; font-size: 11px; text-transform: uppercase; letter-spacing: 0.6px; color: #64748b;">
                                <th>Tanggal</th>
                                <th>Kelas</th>
                                <th>Mata Pelajaran</th>
                                <th>Jam</th>
                                <th>Status</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayat as $item)
                                <tr>
                                    <td class="text-nowrap">
                                        {{ $item->tanggal->locale('id')->isoFormat('dddd, D MMM Y') }}
                                    </td>
                                    <td>{{ $item->jadwal->kelas->nama_kelas }}</td>
                                    <td>{{ $item->jadwal->mataPelajaran->nama_mapel }}</td>
                                    <td class="text-nowrap">Jam ke-{{ $item->jadwal->jam_ke }}</td>
                                    <td>
                                        <span class="badge-status badge-{{ strtolower($item->status) }}">
                                            {{ $item->status }}
                                        </span>
                                    </td>
                                    <td>{{ $item->catatan ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-5 text-center text-secondary">
                                        Belum ada riwayat kehadiran
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($riwayat->hasPages())
                    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
                        <span class="text-secondary small">
                            Menampilkan {{ $riwayat->firstItem() }}–{{ $riwayat->lastItem() }} dari {{ $riwayat->total() }} riwayat
                        </span>
                        {{ $riwayat->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
