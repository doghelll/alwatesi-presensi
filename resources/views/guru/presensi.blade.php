<x-app-layout title="Presensi {{ $jadwal->kelas->nama_kelas }}">
    <!-- Sub-Navbar Bar (Context Bar) -->
    @section('context-bar')
        <div class="context-bar d-print-none shadow-sm">
            <div class="container-xl d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <x-button size="sm" variant="outline-secondary" :pill="true" class="px-3 py-1 text-decoration-none" :href="route('guru.dashboard')" icon="fa-solid fa-chevron-left">
                        Kembali
                    </x-button>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="fw-bold fs-3 text-dark">{{ $jadwal->kelas->nama_kelas }}</span>
                        <span class="text-muted">•</span>
                        <span class="text-secondary fw-semibold">
                            Jam ke-{{ $jadwal->jam_ke }} &mdash; {{ $jadwal->mataPelajaran->nama_mapel }}
                        </span>
                        @if ($jadwal->ruang)
                            <x-badge>{{ $jadwal->ruang }}</x-badge>
                        @endif
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap justify-content-md-end">
                    @if ($jadwalPengganti)
                        <div class="px-3 py-1 rounded-2 small fw-semibold" style="background-color: #fffbeb; color: #92400e; border: 1px solid #fde68a;">
                            <i class="fa-solid fa-user-shield me-1" aria-hidden="true"></i>
                            Menggantikan {{ $jadwal->guru->nama }}
                        </div>
                    @endif
                    <div class="px-3 py-1 rounded-2 text-dark small fw-medium" style="background-color: #f1f5f9; border: 1px solid #e2e8f0;">
                        <i class="fa-regular fa-calendar me-1 text-muted" aria-hidden="true"></i> {{ $tanggalFormatted }}
                    </div>
                    <div class="px-3 py-1 rounded-2 small fw-bold" style="background-color: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;">
                        <i class="fa-regular fa-clock me-1" aria-hidden="true"></i> <span id="context-clock">{{ now()->format('H:i') }}</span>
                    </div>
                </div>
            </div>
        </div>
    @endsection

    <form method="POST" action="{{ route('guru.presensi.store', $jadwal) }}" id="form-presensi">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">

        @if ($sudahDiabsenSebelumnya)
            <div class="alert alert-warning d-flex align-items-center gap-2 mb-4 border-0 shadow-sm" style="border-radius: 12px; background-color: #fffbeb; color: #92400e;">
                <i class="fa-solid fa-lock"></i>
                <span>
                    Presensi untuk jadwal ini sudah dicatat. <strong>Koreksi absensi hanya dapat dilakukan oleh Guru Piket.</strong>
                </span>
            </div>
        @endif

        <!-- Student Attendance Table Card -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; overflow: hidden;">
            <x-data-table :headers="[
                ['label' => 'NO', 'style' => 'width: 70px; padding: 16px 20px;'],
                'NAMA LENGKAP SISWA',
                ['label' => 'STATUS PRESENSI', 'class' => 'text-end', 'style' => 'padding-right: 24px;'],
            ]">
                        @forelse ($jadwal->kelas->muridAktif as $murid)
                            @php
                                $record = $absensi->get($murid->id);
                                $currentStatus = $record?->status ?? 'Hadir';
                                $currentCatatan = $record?->catatan ?? '';
                            @endphp
                            <tr class="student-row" id="row-murid-{{ $murid->id }}">
                                <!-- NO -->
                                <td style="padding: 16px 20px; color: #64748b; font-weight: 500;">
                                    {{ $loop->iteration }}
                                </td>

                                <!-- NAMA SISWA -->
                                <td>
                                    <div class="fw-bold text-dark" style="font-size: 14.5px;">
                                        {{ $murid->nama }}
                                    </div>
                                    <div class="d-flex align-items-center gap-2 mt-1">
                                        <span class="text-secondary small" style="font-size: 12px;">NIS {{ $murid->nis }}</span>

                                        @if (! $sudahDiabsenSebelumnya)
                                            <!-- Catatan Toggle / Preview -->
                                            <button type="button"
                                                    class="btn btn-link p-0 text-decoration-none small text-muted"
                                                    onclick="toggleNoteInput({{ $murid->id }})"
                                                    style="font-size: 11.5px;">
                                                <i class="fa-regular fa-comment-dots text-secondary"></i>
                                                <span id="note-label-{{ $murid->id }}">
                                                    {{ $currentCatatan ? Str::limit($currentCatatan, 25) : '+ Catatan' }}
                                                </span>
                                            </button>
                                        @elseif ($currentCatatan)
                                            <span class="text-muted small" style="font-size: 11.5px;">
                                                <i class="fa-regular fa-comment-dots text-secondary"></i> {{ $currentCatatan }}
                                            </span>
                                        @endif
                                    </div>

                                    @if (! $sudahDiabsenSebelumnya)
                                        <!-- Expandable Note Input -->
                                        <div id="note-wrapper-{{ $murid->id }}" class="mt-2 {{ $currentCatatan ? '' : 'd-none' }}" style="max-width: 380px;">
                                            <x-input
                                                :name="'catatan['.$murid->id.']'"
                                                :id="'note-input-'.$murid->id"
                                                :value="$currentCatatan"
                                                class="form-control form-control-sm"
                                                placeholder="Catatan murid (misal: Dispen OSN, izin UKS...)"
                                                maxlength="500"
                                                oninput="updateNoteLabel({{ $murid->id }}, this.value)"
                                            />
                                        </div>
                                    @endif
                                </td>

                                <!-- STATUS BUTTONS -->
                                <td class="text-end" style="padding-right: 24px;">
                                    <input type="hidden"
                                           name="status[{{ $murid->id }}]"
                                           id="input-status-{{ $murid->id }}"
                                           value="{{ $currentStatus }}"
                                           class="status-input">

                                    <div class="btn-group gap-1 status-btn-group" role="group" aria-label="Status Kehadiran">
                                        @foreach (['Hadir', 'Sakit', 'Izin', 'Dispen', 'Alpha'] as $statusOption)
                                            @if ($sudahDiabsenSebelumnya)
                                                <x-status-pill
                                                    :status="$statusOption"
                                                    :active="$currentStatus === $statusOption"
                                                    disabled
                                                />
                                            @else
                                                <x-status-pill
                                                    :status="$statusOption"
                                                    :active="$currentStatus === $statusOption"
                                                    onclick="setStatus({{ $murid->id }}, '{{ $statusOption }}')"
                                                />
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state colspan="3" title="Tidak ada murid aktif">
                                Tidak ada murid aktif terdaftar di kelas ini.
                            </x-empty-state>
                        @endforelse
            </x-data-table>
        </div>

        <!-- Sticky Bottom Bar (Counters + Simpan Button) -->
        <div class="sticky-attendance-bar">
            <div class="container-xl d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
                <!-- Counters -->
                <div class="d-flex align-items-center flex-wrap gap-4" style="font-size: 14px;">
                    <div class="counter-item d-flex align-items-center gap-2">
                        <i class="fa-solid fa-circle" style="color: #22c55e; font-size: 10px;"></i>
                        <span class="text-dark fw-medium">Hadir:</span>
                        <span id="counter-hadir" class="fw-bold text-dark fs-4">0</span>
                    </div>

                    <div class="counter-item d-flex align-items-center gap-2">
                        <i class="fa-solid fa-circle" style="color: #3b82f6; font-size: 10px;"></i>
                        <span class="text-dark fw-medium">Sakit:</span>
                        <span id="counter-sakit" class="fw-bold fs-4" style="color: #2563eb;">0</span>
                    </div>

                    <div class="counter-item d-flex align-items-center gap-2">
                        <i class="fa-solid fa-circle" style="color: #f59e0b; font-size: 10px;"></i>
                        <span class="text-dark fw-medium">Izin:</span>
                        <span id="counter-izin" class="fw-bold fs-4" style="color: #d97706;">0</span>
                    </div>

                    <div class="counter-item d-flex align-items-center gap-2">
                        <i class="fa-solid fa-circle" style="color: #14b8a6; font-size: 10px;"></i>
                        <span class="text-dark fw-medium">Dispen:</span>
                        <span id="counter-dispen" class="fw-bold fs-4" style="color: #0d9488;">0</span>
                    </div>

                    <div class="counter-item d-flex align-items-center gap-2">
                        <i class="fa-solid fa-circle" style="color: #ef4444; font-size: 10px;"></i>
                        <span class="text-dark fw-medium">Alpha:</span>
                        <span id="counter-alpha" class="fw-bold fs-4" style="color: #dc2626;">0</span>
                    </div>
                </div>

                <!-- Simpan Button -->
                @if (! $sudahDiabsenSebelumnya)
                    <div>
                        <x-button type="submit" class="px-4 py-2" style="border-radius: 10px; font-weight: 700; font-size: 14.5px;" icon="fa-solid fa-floppy-disk">
                            Simpan Absensi
                        </x-button>
                    </div>
                @endif
            </div>
        </div>
    </form>

    @push('styles')
        <style>
            .sticky-attendance-bar {
                position: sticky;
                bottom: 0;
                z-index: 1020;
                background-color: #ffffff;
                border-top: 1px solid #e2e8f0;
                box-shadow: 0 -6px 20px rgba(0, 0, 0, 0.07);
                padding: 16px 0;
                margin-top: 24px;
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            // Set student attendance status
            function setStatus(muridId, status) {
                const hiddenInput = document.getElementById(`input-status-${muridId}`);
                if (hiddenInput) {
                    hiddenInput.value = status;
                }

                const row = document.getElementById(`row-murid-${muridId}`);
                if (row) {
                    const buttons = row.querySelectorAll('.btn-status-pill');
                    buttons.forEach(btn => {
                        btn.className = 'btn-status-pill';
                    });

                    const clickedBtn = Array.from(buttons).find(btn => btn.innerText.trim() === status);
                    if (clickedBtn) {
                        clickedBtn.classList.add(`active-${status.toLowerCase()}`);
                    }
                }

                recalculateCounters();
            }

            // Recalculate Live Attendance Counters
            function recalculateCounters() {
                const statusInputs = document.querySelectorAll('.status-input');
                let counts = { Hadir: 0, Sakit: 0, Izin: 0, Dispen: 0, Alpha: 0 };

                statusInputs.forEach(input => {
                    const val = input.value;
                    if (counts.hasOwnProperty(val)) {
                        counts[val]++;
                    }
                });

                document.getElementById('counter-hadir').innerText = counts.Hadir;
                document.getElementById('counter-sakit').innerText = counts.Sakit;
                document.getElementById('counter-izin').innerText = counts.Izin;
                document.getElementById('counter-dispen').innerText = counts.Dispen;
                document.getElementById('counter-alpha').innerText = counts.Alpha;
            }

            // Toggle optional student note input
            function toggleNoteInput(muridId) {
                const wrapper = document.getElementById(`note-wrapper-${muridId}`);
                if (wrapper) {
                    wrapper.classList.toggle('d-none');
                    if (!wrapper.classList.contains('d-none')) {
                        const input = document.getElementById(`note-input-${muridId}`);
                        if (input) input.focus();
                    }
                }
            }

            function updateNoteLabel(muridId, value) {
                const label = document.getElementById(`note-label-${muridId}`);
                if (label) {
                    label.innerText = value.trim() ? (value.length > 25 ? value.substring(0, 25) + '...' : value) : '+ Catatan';
                }
            }

            // Initial counter calculation on load
            document.addEventListener('DOMContentLoaded', () => {
                recalculateCounters();
            });
        </script>
    @endpush
</x-app-layout>
