<x-app-layout title="Riwayat Absensi Saya">
    <x-page-header title="Riwayat Absensi Saya" subtitle="Tinjau kembali sesi presensi yang telah Anda kirim dan lakukan koreksi bila diperlukan.">
        <x-slot:actions>
            <x-button type="button" size="sm" variant="outline-purple" class="px-3 py-2" icon="fa-solid fa-download" onclick="window.print()">
                Unduh Rekap
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4 col-xl">
            <x-stat-card label="Sesi bulan ini" :value="$totalSesi" icon="fa-solid fa-clipboard-list" />
        </div>
        <div class="col-6 col-md-4 col-xl">
            <x-stat-card label="Total kehadiran" :value="number_format($totalHadir, 0, ',', '.')" icon="fa-solid fa-user-check" icon-color="#22c55e" />
        </div>
        <div class="col-6 col-md-4 col-xl">
            <x-stat-card label="Sakit & izin" :value="number_format($totalSakitIzin, 0, ',', '.')" icon="fa-solid fa-heart-pulse" icon-color="#3b82f6" />
        </div>
        <div class="col-6 col-md-4 col-xl">
            <x-stat-card label="Dispen" :value="number_format($totalDispen, 0, ',', '.')" icon="fa-solid fa-id-badge" icon-color="#14b8a6" />
        </div>
        <div class="col-6 col-md-4 col-xl">
            <x-stat-card label="Alpha" :value="number_format($totalAlpha, 0, ',', '.')" icon="fa-solid fa-circle-exclamation" icon-color="#ef4444" />
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body py-3 px-4">
            <form method="GET" action="{{ route('guru.riwayat') }}" class="row g-3 align-items-center" id="filter-form">
                <div class="col-12 col-md-5">
                    <x-input
                        name="q"
                        label="Cari kelas atau mata pelajaran"
                        :sr-only-label="true"
                        :value="$search"
                        icon="fa-solid fa-magnifying-glass"
                        placeholder="Cari kelas atau mata pelajaran..."
                        onchange="document.getElementById('filter-form').submit()"
                    />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                    <x-select name="bulan" label="Filter bulan" :sr-only-label="true" onchange="document.getElementById('filter-form').submit()">
                        @foreach ($rentangBulan as $val => $label)
                            <option value="{{ $val }}" @selected($selectedBulan === $val)>{{ $label }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                    <x-select name="kelas_id" label="Filter kelas" :sr-only-label="true" onchange="document.getElementById('filter-form').submit()">
                        <option value="">Semua kelas</option>
                        @foreach ($daftarKelas as $k)
                            <option value="{{ $k->id }}" @selected($kelasId == $k->id)>{{ $k->nama_kelas }}</option>
                        @endforeach
                    </x-select>
                </div>
            </form>
        </div>
    </div>

    <!-- Session History Table Card -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
        <x-data-table :headers="[
            ['label' => 'Tanggal', 'style' => 'padding: 14px 20px;'],
            'Kelas',
            'Jam',
            'Mata Pelajaran',
            'Ringkasan',
            ['label' => 'Aksi', 'class' => 'text-end', 'style' => 'padding-right: 24px;'],
        ]">
                    @forelse ($sesiList as $sesi)
                        <tr>
                            <!-- Tanggal -->
                            <td style="padding: 18px 20px; font-weight: 500; color: #334155; font-size: 13.5px;">
                                {{ $sesi->tanggal_formatted }}
                            </td>

                            <!-- Kelas -->
                            <td>
                                <span class="fw-bold text-dark" style="font-size: 14px;">
                                    {{ $sesi->jadwal->kelas->nama_kelas }}
                                </span>
                            </td>

                            <!-- Jam -->
                            <td>
                                <span class="text-secondary fw-medium" style="font-size: 13px;">
                                    Jam ke-{{ $sesi->jadwal->jam_ke }}
                                </span>
                            </td>

                            <!-- Mata Pelajaran -->
                            <td>
                                <span class="text-dark fw-semibold" style="font-size: 13.5px;">
                                    {{ $sesi->jadwal->mataPelajaran->nama_mapel }}
                                </span>
                            </td>

                            <!-- Ringkasan -->
                            <td>
                                <span class="badge bg-purple-lt text-dark px-3 py-2 rounded-pill fw-medium" style="background-color: #f3e8ff; color: #431268; font-size: 12px;">
                                    {{ $sesi->ringkasan }}
                                </span>
                            </td>

                            <!-- Aksi -->
                            <td class="text-end" style="padding-right: 24px;">
                                @if ($sesi->can_edit)
                                    <x-button size="sm" variant="outline-purple" :href="route('guru.presensi.create', $sesi->jadwal)" icon="fa-solid fa-pen-to-square">
                                        Edit
                                    </x-button>
                                @else
                                    <x-button size="sm" variant="outline-secondary" :href="route('guru.presensi.create', $sesi->jadwal)" icon="fa-solid fa-eye">
                                        Lihat
                                    </x-button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-empty-state colspan="6" title="Belum ada riwayat presensi">
                            Riwayat sesi presensi yang telah Anda simpan akan muncul di sini.
                        </x-empty-state>
                    @endforelse
        </x-data-table>
    </div>
</x-app-layout>
