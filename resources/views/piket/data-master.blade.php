<x-app-layout title="Manajemen Data Master">
    @push('styles')
        <style>
            .dm-tabs { display: flex; background: #fff; border: 1px solid var(--app-card-border); border-radius: 12px; overflow: hidden; }
            .dm-tab { flex: 1; text-align: center; padding: 14px 12px; font-weight: 600; font-size: 14px; color: #64748b; text-decoration: none; border-bottom: 3px solid transparent; border-right: 1px solid var(--app-card-border); }
            .dm-tab:last-child { border-right: 0; }
            .dm-tab:hover { color: var(--app-purple); background: #faf7fd; }
            .dm-tab.active { color: var(--app-purple); background: var(--app-purple-soft); border-bottom-color: var(--app-purple); }
            .dm-tab .dm-count { display: inline-block; margin-left: 6px; padding: 1px 9px; border-radius: 20px; background: #f1f5f9; font-size: 11px; color: #64748b; }
            .dm-tab.active .dm-count { background: #fff; color: var(--app-purple); }
            .dm-th { background-color: #f8fafc; font-size: 11px; text-transform: uppercase; letter-spacing: .6px; color: #64748b; }
            .dm-avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--app-purple-soft); color: var(--app-purple); font-weight: 700; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
            .btn-outline-danger-soft { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; font-weight: 600; }
            .btn-outline-danger-soft:hover { background: #dc2626; color: #fff; }
        </style>
    @endpush

    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="page-title fw-extrabold mb-1" style="font-size: 26px; color: #0f172a;">
                Manajemen Data Master
            </h1>
            <p class="text-secondary small mb-0">Kelola data akademik utama yang digunakan dalam proses presensi sekolah.</p>
        </div>

        <div class="d-flex gap-2">
            @if ($tab === 'kelas')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createKelasModal">
                    <i class="fa-solid fa-plus me-2"></i> Tambah Kelas
                </button>
            @elseif ($tab === 'murid')
                <button type="button" class="btn btn-outline-purple" data-bs-toggle="modal" data-bs-target="#importMuridModal">
                    <i class="fa-solid fa-arrow-up-from-bracket me-2"></i> Impor Data
                </button>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createMuridModal">
                    <i class="fa-solid fa-user-plus me-2"></i> Tambah Murid
                </button>
            @elseif ($tab === 'mapel')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createMapelModal">
                    <i class="fa-solid fa-plus me-2"></i> Tambah Mapel
                </button>
            @elseif ($tab === 'tahun-ajaran')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTahunAjaranModal">
                    <i class="fa-solid fa-plus me-2"></i> Tambah Tahun Ajaran
                </button>
            @else
                <button type="button" class="btn btn-primary" data-jadwal-open="create" data-bs-toggle="modal" data-bs-target="#jadwalModal">
                    <i class="fa-solid fa-plus me-2"></i> Tambah Jadwal
                </button>
            @endif
        </div>
    </div>

    <nav class="dm-tabs mb-4" role="tablist" aria-label="Kategori data master">
        <a class="dm-tab {{ $tab === 'kelas' ? 'active' : '' }}" href="{{ route('piket.master', ['tab' => 'kelas']) }}" @if ($tab === 'kelas') aria-current="page" @endif>
            Kelas <span class="dm-count">{{ $jumlahKelasAktif }}</span>
        </a>
        <a class="dm-tab {{ $tab === 'murid' ? 'active' : '' }}" href="{{ route('piket.master', ['tab' => 'murid']) }}" @if ($tab === 'murid') aria-current="page" @endif>
            Murid <span class="dm-count">{{ $jumlahMuridAktif }}</span>
        </a>
        <a class="dm-tab {{ $tab === 'mapel' ? 'active' : '' }}" href="{{ route('piket.master', ['tab' => 'mapel']) }}" @if ($tab === 'mapel') aria-current="page" @endif>
            Mata Pelajaran <span class="dm-count">{{ $jumlahMapelAktif }}</span>
        </a>
        <a class="dm-tab {{ $tab === 'jadwal' ? 'active' : '' }}" href="{{ route('piket.master', ['tab' => 'jadwal']) }}" @if ($tab === 'jadwal') aria-current="page" @endif>
            Jadwal <span class="dm-count">{{ $jumlahJadwal }}</span>
        </a>
        <a class="dm-tab {{ $tab === 'tahun-ajaran' ? 'active' : '' }}" href="{{ route('piket.master', ['tab' => 'tahun-ajaran']) }}" @if ($tab === 'tahun-ajaran') aria-current="page" @endif>
            Tahun Ajaran <span class="dm-count">{{ $jumlahTahunAjaran }}</span>
        </a>
    </nav>

    @include('piket.data-master._'.$tab)
</x-app-layout>
