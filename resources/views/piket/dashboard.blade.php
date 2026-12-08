<x-app-layout title="Dashboard Guru Piket">
    <x-page-header title="Dashboard Piket" subtitle="Overview presensi real-time seluruh kelas hari ini untuk guru penanggung jawab piket." />

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl">
            <x-stat-card tone="hadir" label="Total Hadir" :value="$totalHadir" />
        </div>
        <div class="col-6 col-md-4 col-xl">
            <x-stat-card tone="sakit" label="Total Sakit" :value="$totalSakit" />
        </div>
        <div class="col-6 col-md-4 col-xl">
            <x-stat-card tone="izin" label="Total Izin" :value="$totalIzin" />
        </div>
        <div class="col-6 col-md-4 col-xl">
            <x-stat-card tone="alpha" label="Total Alpha" :value="$totalAlpha" />
        </div>
        <div class="col-12 col-md-4 col-xl">
            <x-stat-card tone="pending" label="Belum Diabsen" :value="$belumDiabsenCount.' Kelas'" />
        </div>
    </div>

    <!-- Filter & Action Bar Card -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body py-3 px-4">
            <form method="GET" action="{{ route('piket.dashboard') }}" class="row g-3 align-items-center justify-content-between" id="piket-filter-form">
                <!-- Left: Date & Search -->
                <div class="col-12 col-lg-7">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-sm-5">
                            <x-input
                                type="date"
                                name="tanggal"
                                :value="$selectedTanggal"
                                icon="fa-regular fa-calendar"
                                onchange="document.getElementById('piket-filter-form').submit()"
                            />
                        </div>

                        <div class="col-12 col-sm-7">
                            <x-input
                                name="q"
                                :value="$search"
                                icon="fa-solid fa-magnifying-glass"
                                placeholder="Cari Kelas atau Guru..."
                                onchange="document.getElementById('piket-filter-form').submit()"
                            />
                        </div>
                    </div>
                </div>

                <!-- Right: Export Buttons -->
                <div class="col-12 col-lg-5 text-lg-end d-flex align-items-center justify-content-lg-end gap-2">
                    <x-export-button type="pdf" size="sm" :href="route('piket.export')" />
                    <x-export-button type="excel" size="sm" :href="route('piket.export')" />
                </div>
            </form>
        </div>
    </div>

    <!-- Monitoring Table Card -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
        <x-data-table :headers="[
            ['label' => 'Kelas', 'style' => 'padding: 14px 20px;'],
            'Jam Ke',
            'Guru Pengajar',
            'Jumlah Siswa',
            'Status',
            ['label' => 'Aksi', 'class' => 'text-end', 'style' => 'padding-right: 24px;'],
        ]">
                    @forelse ($jadwalList as $item)
                        <tr style="cursor: pointer;" onclick="window.location='{{ route('piket.kelas.detail', [$item->kelas, 'tanggal' => $selectedTanggal]) }}'">
                            <!-- Kelas -->
                            <td style="padding: 18px 20px;">
                                <a href="{{ route('piket.kelas.detail', [$item->kelas, 'tanggal' => $selectedTanggal]) }}" class="fw-bold text-dark text-decoration-none fs-4 hover-purple">
                                    {{ $item->kelas->nama_kelas }}
                                </a>
                                @if ($item->ruang)
                                    <span class="text-secondary small d-block">{{ $item->ruang }}</span>
                                @endif
                            </td>

                            <!-- Jam Ke -->
                            <td>
                                <div class="fw-semibold text-secondary" style="font-size: 13.5px;">
                                    Jam ke-{{ $item->jam_ke }}
                                </div>
                                <div class="text-muted small">
                                    {{ $item->mataPelajaran->nama_mapel }}
                                </div>
                            </td>

                            <!-- Guru Pengajar -->
                            <td>
                                <div class="fw-medium text-dark" style="font-size: 14px;">
                                    {{ $item->guru->nama }}
                                </div>
                                @if (isset($item->guru_pengganti))
                                    <x-badge tone="amber" class="small mt-1">
                                        Pengganti: {{ $item->guru_pengganti->nama }}
                                    </x-badge>
                                @endif
                            </td>

                            <!-- Jumlah Siswa -->
                            <td>
                                <span class="text-secondary fw-medium" style="font-size: 13.5px;">
                                    {{ $item->kelas->muridAktif->count() }} Siswa
                                </span>
                            </td>

                            <!-- Status -->
                            <td>
                                @if ($item->sudah_diabsen)
                                    <x-status-badge status="Sudah Diabsen" />
                                @else
                                    <x-status-badge status="Belum Diabsen" />
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="text-end" style="padding-right: 24px;">
                                <div class="d-flex justify-content-end gap-2" onclick="event.stopPropagation();">
                                    @if ($item->sudah_diabsen)
                                        <a href="{{ route('piket.presensi.create', [$item, 'tanggal' => $selectedTanggal]) }}" class="btn btn-sm btn-outline-purple rounded-pill px-3 py-1">
                                            <i class="fa-solid fa-pen-to-square me-1 small"></i> Koreksi
                                        </a>
                                    @else
                                        <a href="{{ route('piket.presensi.create', [$item, 'tanggal' => $selectedTanggal]) }}" class="btn btn-sm btn-primary rounded-pill px-3 py-1">
                                            <i class="fa-solid fa-clipboard-check me-1 small"></i> Isi Presensi
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state colspan="6" icon="fa-regular fa-calendar-xmark" title="Tidak ada jadwal ditemukan">
                            Tidak ada jadwal mengajar pada kriteria pencarian ini.
                        </x-empty-state>
                    @endforelse
        </x-data-table>
    </div>
</x-app-layout>
