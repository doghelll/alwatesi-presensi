<x-app-layout title="Catatan Wali Kelas">
    @php
        $hasActiveFilter = $selectedKelasId !== null
            || $selectedMuridId !== null
            || $selectedStatus !== null
            || $selectedBulan !== now()->format('Y-m');
    @endphp

    <x-page-header
        title="Catatan Wali Kelas"
        subtitle="Pantau catatan guru pengajar dan ketidakhadiran murid di kelas binaan Anda untuk tindak lanjut teguran."
    >
        <x-slot:actions>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @foreach ($daftarKelas as $kelas)
                    <span class="badge px-3 py-2 fw-semibold" style="background-color: #f4ecf9; color: #431268; border: 1px solid #e9d5ff; font-size: 12.5px;">
                        {{ $kelas->nama_kelas }}
                    </span>
                @endforeach
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <x-stat-card
                label="Total temuan"
                :value="number_format($totalTemuan, 0, ',', '.')"
                icon="fa-solid fa-clipboard-list"
                :hint="$periodeLabel"
            />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card
                label="Catatan guru"
                :value="number_format($totalCatatan, 0, ',', '.')"
                icon="fa-regular fa-comment-dots"
                icon-color="#3b82f6"
                hint="Dengan catatan tertulis"
            />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card
                label="Siswa alpha"
                :value="number_format($totalAlpha, 0, ',', '.')"
                icon="fa-solid fa-circle-exclamation"
                icon-color="#ef4444"
                hint="Perlu perhatian teguran"
            />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card
                label="Belum ditindaklanjuti"
                :value="number_format($belumDitindaklanjuti, 0, ',', '.')"
                icon="fa-regular fa-bell"
                icon-color="#d97706"
                hint="Menunggu tindak lanjut"
            />
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body py-3 px-4">
            <form method="GET" action="{{ route('guru.wali-kelas') }}" class="row g-3 align-items-end" id="wali-kelas-filter-form">
                <div class="col-12 col-sm-6 col-lg-3">
                    <x-select name="kelas_id" label="Kelas Binaan" onchange="const muridSelect = document.getElementById('murid_id'); if (muridSelect) { muridSelect.value = ''; } this.form.submit()">
                        @if ($daftarKelas->count() > 1)
                            <option value="">Semua kelas binaan</option>
                            @foreach ($daftarKelas as $kelas)
                                <option value="{{ $kelas->id }}" @selected($selectedKelasId === $kelas->id)>
                                    {{ $kelas->nama_kelas }}
                                </option>
                            @endforeach
                        @else
                            <option value="{{ $daftarKelas->first()->id }}" selected>
                                {{ $daftarKelas->first()->nama_kelas }}
                            </option>
                        @endif
                    </x-select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <x-select name="bulan" label="Bulan" onchange="this.form.submit()">
                        @foreach ($rentangBulan as $val => $label)
                            <option value="{{ $val }}" @selected($selectedBulan === $val)>{{ $label }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <x-select name="murid_id" label="Murid" onchange="this.form.submit()">
                        <option value="">Semua murid</option>
                        @foreach ($daftarMurid as $murid)
                            <option value="{{ $murid->id }}" @selected($selectedMuridId === $murid->id)>
                                {{ $murid->nama }} ({{ $murid->nis }})
                            </option>
                        @endforeach
                    </x-select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <x-select name="status" label="Status Kehadiran" onchange="this.form.submit()">
                        <option value="">Semua status</option>
                        @foreach ($statusOptions as $statusOption)
                            <option value="{{ $statusOption }}" @selected($selectedStatus === $statusOption)>
                                {{ $statusOption }}
                            </option>
                        @endforeach
                    </x-select>
                </div>

                @if ($hasActiveFilter)
                    <div class="col-12 d-flex justify-content-end pt-1">
                        <a href="{{ route('guru.wali-kelas') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="fa-solid fa-rotate-left me-1" aria-hidden="true"></i> Reset filter
                        </a>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
            <div>
                <h2 class="card-title fw-bold text-dark mb-0" style="font-size: 16px;">Daftar Catatan &amp; Ketidakhadiran Murid</h2>
                <div class="text-secondary small mt-1">
                    {{ number_format($catatanList->total(), 0, ',', '.') }} catatan tercatat pada {{ $periodeLabel }}
                </div>
            </div>
            <span class="small text-secondary fw-medium">
                <i class="fa-solid fa-lock me-1" aria-hidden="true"></i> Tampilan baca saja
            </span>
        </div>

        <x-data-table :headers="[
            ['label' => 'Tanggal', 'style' => 'padding: 14px 20px;'],
            'Murid',
            'Mata Pelajaran',
            'Status',
            'Catatan',
            'Guru Pencatat',
            ['label' => 'Tindak Lanjut', 'style' => 'padding-right: 24px;'],
        ]">
            @forelse ($catatanList as $item)
                <tr>
                    <td class="text-nowrap" style="padding: 16px 20px;">
                        <div class="fw-semibold text-dark" style="font-size: 13.5px;">
                            {{ $item->tanggal->locale('id')->isoFormat('D MMM Y') }}
                        </div>
                        <div class="text-secondary small">
                            {{ $item->tanggal->locale('id')->isoFormat('dddd') }}
                        </div>
                    </td>

                    <td>
                        <div class="fw-bold text-dark" style="font-size: 14px;">
                            {{ $item->murid->nama }}
                        </div>
                        <div class="text-secondary small">
                            NIS {{ $item->murid->nis }} &middot; {{ $item->murid->kelas->nama_kelas ?? '-' }}
                        </div>
                    </td>

                    <td>
                        <div class="fw-semibold text-dark" style="font-size: 13.5px;">
                            {{ $item->jadwal->mataPelajaran->nama_mapel ?? '-' }}
                        </div>
                        <div class="text-secondary small">
                            Jam ke-{{ $item->jadwal->jam_ke ?? '-' }}
                        </div>
                    </td>

                    <td class="text-nowrap">
                        <x-status-badge :status="$item->status" />
                    </td>

                    <td style="min-width: 220px; max-width: 300px; white-space: normal;">
                        @if (filled($item->catatan))
                            <div class="text-dark" style="font-size: 13.5px;">{{ $item->catatan }}</div>
                        @else
                            <span class="text-secondary small">Tidak ada catatan tertulis</span>
                        @endif
                    </td>

                    <td class="text-nowrap">
                        <div class="fw-medium text-dark" style="font-size: 13.5px;">
                            {{ $item->pencatat->nama ?? '-' }}
                        </div>
                        @if ($item->dicatat_oleh === auth()->id())
                            <div class="text-secondary small">(Anda)</div>
                        @endif
                    </td>

                    @php
                        $tindakLanjut = $item->tindakLanjutWaliKelas->first();
                    @endphp
                    <td style="min-width: 230px; padding-right: 24px;">
                        @if ($tindakLanjut)
                            <div class="d-flex align-items-start gap-2">
                                <i class="fa-solid fa-check mt-1" style="color: #15803d;" aria-hidden="true"></i>
                                <div>
                                    <div class="small fw-semibold" style="color: #15803d;">Sudah ditindaklanjuti</div>
                                    <div class="text-secondary small">
                                        {{ $tindakLanjut->ditindaklanjuti_at->locale('id')->isoFormat('D MMM Y, HH.mm') }}
                                    </div>
                                    @if (filled($tindakLanjut->catatan))
                                        <div class="text-dark small mt-1">{{ $tindakLanjut->catatan }}</div>
                                    @endif
                                </div>
                            </div>
                        @else
                            <form method="POST" action="{{ route('guru.wali-kelas.tindak-lanjut.store', $item) }}">
                                @csrf
                                <label for="tindak-lanjut-{{ $item->id }}" class="visually-hidden">Catatan tindak lanjut {{ $item->murid->nama }}</label>
                                <textarea
                                    id="tindak-lanjut-{{ $item->id }}"
                                    name="catatan"
                                    class="form-control form-control-sm mb-2"
                                    rows="2"
                                    maxlength="1000"
                                    placeholder="Catatan teguran (opsional)"
                                ></textarea>
                                <button type="submit" class="btn btn-sm btn-outline-purple">
                                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i> Tandai ditindaklanjuti
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <x-empty-state colspan="7" icon="fa-regular fa-clipboard" title="Belum ada catatan atau ketidakhadiran">
                    Belum ada catatan guru pengajar atau ketidakhadiran murid pada periode dan filter yang dipilih.
                </x-empty-state>
            @endforelse
        </x-data-table>

        @if ($catatanList->hasPages())
            <div class="card-footer bg-white d-flex justify-content-end">
                {{ $catatanList->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
