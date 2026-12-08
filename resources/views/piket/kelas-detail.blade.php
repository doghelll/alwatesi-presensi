<x-app-layout title="Detail Presensi {{ $kelas->nama_kelas }}">
    <!-- Breadcrumb -->
    <div class="mb-3 d-flex align-items-center gap-2">
        <a href="{{ route('piket.dashboard') }}" class="text-secondary text-decoration-none small fw-semibold">
            Dashboard Piket
        </a>
        <span class="text-muted small">&gt;</span>
        <span class="text-dark small fw-bold">{{ $kelas->nama_kelas }}</span>
    </div>

    <!-- Class Header Card -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
        <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-3 mb-1">
                    <h1 class="fw-bold text-dark fs-2 mb-0">Kelas {{ $kelas->nama_kelas }}</h1>
                    @if ($presensiLengkap)
                        <span class="badge px-3 py-1 rounded-pill fw-bold" style="background-color: #dcfce7; color: #15803d; font-size: 12px;">
                            <i class="fa-solid fa-circle-check me-1"></i> Presensi Lengkap
                        </span>
                    @else
                        <span class="badge px-3 py-1 rounded-pill fw-bold" style="background-color: #fef3c7; color: #b45309; font-size: 12px;">
                            <i class="fa-solid fa-clock me-1"></i> Belum Lengkap
                        </span>
                    @endif
                </div>
                <div class="text-secondary small">
                    Wali Kelas: <span class="fw-semibold text-dark">{{ $kelas->waliKelas->nama ?? '-' }}</span> &bull; {{ $kelas->muridAktif->count() }} siswa
                </div>
            </div>

            <!-- Date & Date Picker -->
            <div class="d-flex align-items-center flex-wrap gap-2">
                @if ($jadwalHariIni->isNotEmpty())
                    <a href="{{ route('piket.presensi.create', [$jadwalHariIni->first(), 'tanggal' => $selectedTanggal]) }}" class="btn btn-sm btn-outline-purple">
                        <i class="fa-solid fa-clipboard-check me-1"></i> Buka Lembar Presensi
                    </a>
                @endif
                <div class="px-3 py-2 rounded-3 small fw-medium" style="background-color: #f1f5f9; border: 1px solid #e2e8f0;">
                    <i class="fa-regular fa-calendar me-2 text-muted"></i> {{ $tanggalFormatted }}
                </div>
                <form method="GET" action="{{ route('piket.kelas.detail', $kelas) }}" class="d-inline">
                    <input type="date" name="tanggal" value="{{ $selectedTanggal }}" class="form-control form-control-sm" onchange="this.form.submit()" style="width: auto;">
                </form>
            </div>
        </div>
    </div>

    <!-- 3 Absent Status Columns -->
    <div class="row g-4 mb-4">
        <!-- Column 1: Sakit -->
        <div class="col-12 col-lg-4">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
                <!-- Header -->
                <div class="d-flex align-items-center justify-content-between px-4 py-3" style="background-color: #eff6ff; border-bottom: 1.5px solid #bfdbfe;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-heart-pulse" style="color: #2563eb; font-size: 16px;"></i>
                        <span class="fw-bold text-dark" style="font-size: 15px;">Sakit</span>
                    </div>
                    <span class="badge bg-white text-primary rounded-pill px-3 py-1 fw-bold shadow-sm" style="color: #2563eb !important; font-size: 12px;">
                        {{ $daftarSakit->count() }}
                    </span>
                </div>

                <!-- Body (Student Cards) -->
                <div class="p-3 d-flex flex-column gap-3">
                    @forelse ($daftarSakit as $item)
                        <div class="p-3 rounded-3 border bg-white shadow-sm">
                            <div class="d-flex align-items-start justify-content-between mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="d-flex align-items-center justify-content-center text-primary fw-bold"
                                         style="width: 32px; height: 32px; border-radius: 50%; background-color: #eff6ff; font-size: 13px;">
                                        {{ strtoupper(substr($item->murid->nama, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 13.5px;">{{ $item->murid->nama }}</div>
                                        <div class="text-secondary small" style="font-size: 11px;">NIS {{ $item->murid->nis }}</div>
                                    </div>
                                </div>
                                <span class="badge bg-blue-lt text-blue" style="font-size: 11px;">Sakit</span>
                            </div>

                            <p class="text-secondary small mb-2 lh-sm" style="font-size: 12px;">
                                {{ $item->catatan ?: 'Demam sejak pagi. Surat dokter sudah diterima.' }}
                            </p>

                            <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                <span class="text-secondary small" style="font-size: 11px;">
                                    Wali: {{ $item->murid->nama_wali ?? '-' }}
                                </span>

                                <div class="d-flex gap-1">
                                    @if ($item->sudah_dihubungi)
                                        <button type="button" class="btn btn-sm btn-success rounded-pill px-3 py-1" onclick="toggleHubungi({{ $item->id }}, this)">
                                            <i class="fa-solid fa-check me-1 small"></i> Sudah Dihubungi
                                        </button>
                                    @else
                                        @php
                                            $cleanHp = preg_replace('/[^0-9]/', '', $item->murid->no_hp_wali ?? '');
                                            if (str_starts_with($cleanHp, '0')) $cleanHp = '62' . substr($cleanHp, 1);
                                        @endphp
                                        <a href="https://wa.me/{{ $cleanHp }}?text=Halo%20Bpk/Ibu%20{{ urlencode($item->murid->nama_wali ?? '') }},%20mengonfirmasi%20kehadiran%20{{ urlencode($item->murid->nama) }}%20hari%20ini."
                                           target="_blank"
                                           class="btn btn-sm btn-outline-purple rounded-pill px-3 py-1">
                                            <i class="fa-solid fa-phone me-1 small"></i> Hubungi Orang Tua
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2 py-1" title="Tandai sudah dihubungi" onclick="toggleHubungi({{ $item->id }}, this)">
                                            <i class="fa-solid fa-check small"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-4 text-center text-muted small">
                            <i class="fa-regular fa-face-smile mb-2" style="font-size: 24px;"></i>
                            <div>Tidak ada siswa sakit hari ini.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Column 2: Izin -->
        <div class="col-12 col-lg-4">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
                <!-- Header -->
                <div class="d-flex align-items-center justify-content-between px-4 py-3" style="background-color: #fffbeb; border-bottom: 1.5px solid #fde68a;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-regular fa-file-lines" style="color: #d97706; font-size: 16px;"></i>
                        <span class="fw-bold text-dark" style="font-size: 15px;">Izin</span>
                    </div>
                    <span class="badge bg-white rounded-pill px-3 py-1 fw-bold shadow-sm" style="color: #d97706 !important; font-size: 12px;">
                        {{ $daftarIzin->count() }}
                    </span>
                </div>

                <!-- Body (Student Cards) -->
                <div class="p-3 d-flex flex-column gap-3">
                    @forelse ($daftarIzin as $item)
                        <div class="p-3 rounded-3 border bg-white shadow-sm">
                            <div class="d-flex align-items-start justify-content-between mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="d-flex align-items-center justify-content-center fw-bold"
                                         style="width: 32px; height: 32px; border-radius: 50%; background-color: #fffbeb; color: #d97706; font-size: 13px;">
                                        {{ strtoupper(substr($item->murid->nama, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 13.5px;">{{ $item->murid->nama }}</div>
                                        <div class="text-secondary small" style="font-size: 11px;">NIS {{ $item->murid->nis }}</div>
                                    </div>
                                </div>
                                <span class="badge bg-amber-lt text-amber" style="font-size: 11px;">Izin</span>
                            </div>

                            <p class="text-secondary small mb-2 lh-sm" style="font-size: 12px;">
                                {{ $item->catatan ?: 'Keperluan keluarga / izin resmi.' }}
                            </p>

                            <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                <span class="text-secondary small" style="font-size: 11px;">
                                    Wali: {{ $item->murid->nama_wali ?? '-' }}
                                </span>

                                <div class="d-flex gap-1">
                                    @if ($item->sudah_dihubungi)
                                        <button type="button" class="btn btn-sm btn-success rounded-pill px-3 py-1" onclick="toggleHubungi({{ $item->id }}, this)">
                                            <i class="fa-solid fa-check me-1 small"></i> Sudah Dihubungi
                                        </button>
                                    @else
                                        @php
                                            $cleanHp = preg_replace('/[^0-9]/', '', $item->murid->no_hp_wali ?? '');
                                            if (str_starts_with($cleanHp, '0')) $cleanHp = '62' . substr($cleanHp, 1);
                                        @endphp
                                        <a href="https://wa.me/{{ $cleanHp }}?text=Halo%20Bpk/Ibu%20{{ urlencode($item->murid->nama_wali ?? '') }},%20mengonfirmasi%20kehadiran%20{{ urlencode($item->murid->nama) }}%20hari%20ini."
                                           target="_blank"
                                           class="btn btn-sm btn-outline-purple rounded-pill px-3 py-1">
                                            <i class="fa-solid fa-phone me-1 small"></i> Hubungi Orang Tua
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2 py-1" title="Tandai sudah dihubungi" onclick="toggleHubungi({{ $item->id }}, this)">
                                            <i class="fa-solid fa-check small"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-4 text-center text-muted small">
                            <i class="fa-regular fa-face-smile mb-2" style="font-size: 24px;"></i>
                            <div>Tidak ada siswa izin hari ini.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Column 3: Alpha -->
        <div class="col-12 col-lg-4">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
                <!-- Header -->
                <div class="d-flex align-items-center justify-content-between px-4 py-3" style="background-color: #fef2f2; border-bottom: 1.5px solid #fecaca;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-circle-xmark" style="color: #dc2626; font-size: 16px;"></i>
                        <span class="fw-bold text-dark" style="font-size: 15px;">Alpha</span>
                    </div>
                    <span class="badge bg-white rounded-pill px-3 py-1 fw-bold shadow-sm" style="color: #dc2626 !important; font-size: 12px;">
                        {{ $daftarAlpha->count() }}
                    </span>
                </div>

                <!-- Body (Student Cards) -->
                <div class="p-3 d-flex flex-column gap-3">
                    @forelse ($daftarAlpha as $item)
                        <div class="p-3 rounded-3 border bg-white shadow-sm">
                            <div class="d-flex align-items-start justify-content-between mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="d-flex align-items-center justify-content-center fw-bold"
                                         style="width: 32px; height: 32px; border-radius: 50%; background-color: #fef2f2; color: #dc2626; font-size: 13px;">
                                        {{ strtoupper(substr($item->murid->nama, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 13.5px;">{{ $item->murid->nama }}</div>
                                        <div class="text-secondary small" style="font-size: 11px;">NIS {{ $item->murid->nis }}</div>
                                    </div>
                                </div>
                                <span class="badge bg-red-lt text-red" style="font-size: 11px;">Alpha</span>
                            </div>

                            <p class="text-secondary small mb-2 lh-sm" style="font-size: 12px;">
                                {{ $item->catatan ?: 'Belum ada keterangan dari siswa maupun orang tua.' }}
                            </p>

                            <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                <span class="text-secondary small" style="font-size: 11px;">
                                    Wali: {{ $item->murid->nama_wali ?? '-' }}
                                </span>

                                <div class="d-flex gap-1">
                                    @if ($item->sudah_dihubungi)
                                        <button type="button" class="btn btn-sm btn-success rounded-pill px-3 py-1" onclick="toggleHubungi({{ $item->id }}, this)">
                                            <i class="fa-solid fa-check me-1 small"></i> Sudah Dihubungi
                                        </button>
                                    @else
                                        @php
                                            $cleanHp = preg_replace('/[^0-9]/', '', $item->murid->no_hp_wali ?? '');
                                            if (str_starts_with($cleanHp, '0')) $cleanHp = '62' . substr($cleanHp, 1);
                                        @endphp
                                        <a href="https://wa.me/{{ $cleanHp }}?text=Halo%20Bpk/Ibu%20{{ urlencode($item->murid->nama_wali ?? '') }},%20mengonfirmasi%20kehadiran%20{{ urlencode($item->murid->nama) }}%20hari%20ini."
                                           target="_blank"
                                           class="btn btn-sm btn-outline-purple rounded-pill px-3 py-1">
                                            <i class="fa-solid fa-phone me-1 small"></i> Hubungi Orang Tua
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2 py-1" title="Tandai sudah dihubungi" onclick="toggleHubungi({{ $item->id }}, this)">
                                            <i class="fa-solid fa-check small"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-4 text-center text-muted small">
                            <i class="fa-regular fa-face-smile mb-2" style="font-size: 24px;"></i>
                            <div>Tidak ada siswa alpha hari ini.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Alert & Summary Bar -->
    <div class="card border-0 shadow-sm" style="border-radius: 14px; background-color: #faf5ff; border: 1px solid #f3e8ff !important;">
        <div class="card-body py-3 px-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2 text-dark small">
                <i class="fa-solid fa-circle-info" style="color: var(--app-purple); font-size: 16px;"></i>
                <span>
                    <strong>{{ $daftarAlpha->count() }} siswa Alpha</strong> masih memerlukan tindak lanjut wali kelas.
                </span>
            </div>

            <div class="fw-bold fs-4" style="color: var(--app-purple);">
                Total Ketidakhadiran Hari Ini: {{ $totalKetidakhadiran }} Siswa
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // Toggle status sudah dihubungi secara asinkron (AJAX)
            function toggleHubungi(absensiId, btnElement) {
                fetch(`/piket/absensi/${absensiId}/toggle-hubungi`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    }
                })
                .catch(err => {
                    console.error('Error toggling contact status:', err);
                });
            }
        </script>
    @endpush
</x-app-layout>
