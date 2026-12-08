<x-app-layout title="Dashboard Guru">
    @php
        $hour = (int) now()->format('H');
        $salam = match (true) {
            $hour >= 5 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    @endphp

    <x-page-header :title="$salam.', '.auth()->user()->nama" subtitle="Berikut jadwal mengajar dan status presensi Anda hari ini.">
        <x-slot:actions>
            <div class="d-flex align-items-center bg-white border px-3 py-2 rounded-pill shadow-sm text-secondary small">
                <i class="fa-regular fa-calendar me-2 text-primary"></i>
                <span class="fw-semibold text-dark">{{ $tanggalFormatted }}</span>
            </div>
        </x-slot:actions>
    </x-page-header>

    <!-- Top KPI Row -->
    <div class="row g-3 mb-4">
        <!-- Digital Clock Card (Left) -->
        <div class="col-12 col-lg-4 col-xl-3">
            <div class="card h-100 text-white border-0 shadow-sm" style="background-color: var(--app-purple); border-radius: 16px; padding: 22px;">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="fa-regular fa-clock" style="color: rgba(255,255,255,0.7);"></i>
                    <span style="font-size: 11px; font-weight: 700; letter-spacing: 0.8px; color: rgba(255,255,255,0.7); text-transform: uppercase;">Waktu Sekarang</span>
                </div>
                <div id="live-clock" style="font-size: 38px; font-weight: 800; letter-spacing: 1.5px; line-height: 1.1; margin: 8px 0;">
                    {{ now()->format('H:i:s') }}
                </div>
                <div style="font-size: 12px; color: rgba(255,255,255,0.75);">
                    {{ $tanggalFormatted }}
                </div>
            </div>
        </div>

        <!-- Summary & Notification Card (Right) -->
        <div class="col-12 col-lg-8 col-xl-9">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 16px; padding: 22px;">
                <div class="small fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.8px; font-size: 11px;">
                    Ringkasan Hari Ini
                </div>
                <div class="row align-items-center g-3">
                    <div class="col-auto">
                        <div class="d-flex align-items-center gap-4 pe-md-4 border-end-md">
                            <div>
                                <div style="font-size: 34px; font-weight: 800; color: #0f172a; line-height: 1;">
                                    {{ $totalJadwal }}
                                </div>
                                <div class="text-secondary small mt-1" style="font-size: 12px;">Jadwal mengajar</div>
                            </div>
                            <div>
                                <div style="font-size: 34px; font-weight: 800; color: #16a34a; line-height: 1;">
                                    {{ $sudahDiabsen }}
                                </div>
                                <div class="text-secondary small mt-1" style="font-size: 12px;">Sudah diabsen</div>
                            </div>
                            <div>
                                <div style="font-size: 34px; font-weight: 800; color: #d97706; line-height: 1;">
                                    {{ $perluTindakan }}
                                </div>
                                <div class="text-secondary small mt-1" style="font-size: 12px;">Perlu tindakan</div>
                            </div>
                        </div>
                    </div>

                    @if ($nextScheduleAlert)
                        <div class="col">
                            <div class="d-flex align-items-center gap-3 p-3 rounded-3"
                                 style="background-color: #fffbeb; border: 1px solid #fef3c7; color: #92400e;">
                                <div class="d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width: 36px; height: 36px; background-color: #fde68a; border-radius: 50%; color: #b45309;">
                                    <i class="fa-regular fa-bell"></i>
                                </div>
                                <div class="small fw-semibold lh-sm">
                                    {{ $nextScheduleAlert['message'] }}
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Main Schedule Table Card -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h2 class="card-title fw-bold text-dark mb-0" style="font-size: 16px;">Jadwal Mengajar Hari Ini</h2>
            <div class="text-secondary small mt-1">
                {{ $totalJadwal }} jadwal &bull; {{ $tanggalFormatted }}
            </div>
        </div>

        <x-data-table :headers="[
            ['label' => 'Jam Pelajaran', 'style' => 'padding: 14px 20px;'],
            'Kelas',
            'Mata Pelajaran',
            'Status',
            ['label' => 'Aksi', 'class' => 'text-end', 'style' => 'padding-right: 24px;'],
        ]">
                    @forelse ($jadwal as $item)
                        <tr>
                            <!-- Jam Pelajaran -->
                            <td style="padding: 18px 20px;">
                                <div class="fw-bold text-dark" style="font-size: 14px;">
                                    Jam ke-{{ $item->jam_ke }}
                                </div>
                                <div class="text-secondary small mt-0" style="font-size: 12px;">
                                    @if ($item->jamPelajaran)
                                        {{ substr($item->jamPelajaran->jam_mulai, 0, 5) }}–{{ substr($item->jamPelajaran->jam_selesai, 0, 5) }}
                                    @else
                                        -
                                    @endif
                                </div>
                            </td>

                            <!-- Kelas -->
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold text-dark" style="font-size: 14px;">
                                        {{ $item->kelas->nama_kelas }}
                                    </span>
                                    @if (!empty($item->is_pengganti))
                                        <x-badge tone="amber" style="font-size: 10px;">Pengganti</x-badge>
                                    @else
                                        @if ($item->pengganti_hari_ini)
                                            <x-badge tone="secondary" style="font-size: 10px;">Digantikan</x-badge>
                                        @endif
                                    @endif
                                    @if ($item->ruang)
                                        <x-badge style="font-size: 10px;">{{ $item->ruang }}</x-badge>
                                    @endif
                                </div>
                                @if (!empty($item->is_pengganti))
                                    <div class="text-secondary small mt-1">
                                        Menggantikan {{ $item->guru->nama }}
                                        @if ($item->pengganti_hari_ini?->alasan)
                                            · {{ $item->pengganti_hari_ini->alasan }}
                                        @endif
                                    </div>
                                @elseif ($item->pengganti_hari_ini)
                                    <div class="text-secondary small mt-1">
                                        Digantikan oleh {{ $item->pengganti_hari_ini->guruPengganti->nama }}
                                    </div>
                                @endif
                                </div>
                            </td>

                            <!-- Mata Pelajaran -->
                            <td>
                                <div class="text-secondary fw-semibold" style="font-size: 14px; color: #334155 !important;">
                                    {{ $item->mataPelajaran->nama_mapel }}
                                </div>
                            </td>

                            <!-- Status Kehadiran -->
                            <td>
                                @if ($item->sudah_diabsen)
                                    <x-status-badge status="Sudah Diabsen" />
                                @else
                                    <x-status-badge status="Belum Diabsen" />
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="text-end" style="padding-right: 24px;">
                                @if ($item->sudah_diabsen)
                                    <x-button size="sm" variant="outline-purple" :href="route('guru.presensi.create', $item)" icon="fa-solid fa-pen-to-square">
                                        Lihat
                                    </x-button>
                                @else
                                    <x-button size="sm" :href="route('guru.presensi.create', $item)" icon="fa-solid fa-clipboard-check">
                                        Isi Presensi
                                    </x-button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-empty-state colspan="5" icon="fa-regular fa-calendar-xmark" title="Tidak ada jadwal mengajar hari ini">
                            Anda tidak memiliki jadwal mengajar pada hari {{ $hari }}.
                        </x-empty-state>
                    @endforelse
        </x-data-table>
    </div>

    @push('scripts')
        <script>
            // Live dynamic digital clock
            function updateClock() {
                const now = new Date();
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const seconds = String(now.getSeconds()).padStart(2, '0');
                const clockElement = document.getElementById('live-clock');
                if (clockElement) {
                    clockElement.innerText = `${hours}:${minutes}:${seconds}`;
                }
            }
            setInterval(updateClock, 1000);
        </script>
    @endpush
</x-app-layout>
