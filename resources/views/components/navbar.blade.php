<header class="navbar navbar-expand-md d-print-none"
    style="background-color: var(--app-purple); border-bottom: 1px solid rgba(255, 255, 255, 0.08); padding-top: 10px; padding-bottom: 10px;">
    <div class="container-xl">
        <!-- Logo & Brand -->
        <div class="d-flex align-items-center">
            <a href="{{ auth()->check() ? (auth()->user()->isPiket() ? route('piket.dashboard') : route('guru.dashboard')) : route('login') }}"
                class="d-flex align-items-center text-decoration-none me-3">
                <div class="d-flex align-items-center justify-content-center text-white"
                    style="width: 38px; height: 38px; background: rgba(255, 255, 255, 0.16); border-radius: 10px; font-size: 18px;">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div class="ms-2 d-flex flex-column">
                    <span class="fw-bold text-white lh-sm" style="font-size: 15px; letter-spacing: -0.2px;">SMA Negeri 8
                        Mandiri</span>
                    <span
                        style="font-size: 9px; font-weight: 700; letter-spacing: 0.8px; color: rgba(255, 255, 255, 0.65);">PRESENSI
                        DIGITAL</span>
                </div>
            </a>
        </div>

        <!-- Mobile Toggler -->
        <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse"
            data-bs-target="#navbar-menu" aria-controls="navbar-menu" aria-expanded="false"
            aria-label="Toggle navigation">
            <i class="fa-solid fa-bars"></i>
        </button>

        <!-- Navigation Tabs (Center) -->
        <div class="collapse navbar-collapse order-3 order-md-2" id="navbar-menu">
            <div
                class="d-flex flex-column flex-md-row flex-fill align-items-md-center justify-content-start my-2 my-md-0 ms-md-4">
                <ul class="navbar-nav gap-1">
                    @auth
                        @if (auth()->user()->isPiket())
                            <li class="nav-item">
                                <a class="nav-pill-link {{ request()->routeIs('piket.dashboard*') || request()->routeIs('piket.kelas*') ? 'active' : '' }}"
                                    href="{{ route('piket.dashboard') }}">
                                    Dashboard Piket
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-pill-link {{ request()->routeIs('piket.riwayat*') ? 'active' : '' }}"
                                    href="{{ route('piket.riwayat') }}">
                                    Rekap Kehadiran Siswa
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-pill-link {{ request()->routeIs('piket.master*') ? 'active' : '' }}"
                                    href="{{ route('piket.master') }}">
                                    Kelola Data
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-pill-link {{ request()->routeIs('piket.export*') ? 'active' : '' }}"
                                    href="{{ route('piket.export') }}">
                                    Cetak Laporan
                                </a>
                            </li>
                        @else
                            <li class="nav-item">
                                <a class="nav-pill-link {{ request()->routeIs('guru.dashboard*') || request()->routeIs('guru.presensi*') ? 'active' : '' }}"
                                    href="{{ route('guru.dashboard') }}">
                                    Beranda
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-pill-link {{ request()->routeIs('guru.riwayat*') ? 'active' : '' }}"
                                    href="{{ route('guru.riwayat') }}">
                                    Rekap Mengajar
                                </a>
                            </li>
                            @if (!empty($isWaliKelas))
                                <li class="nav-item">
                                    <a class="nav-pill-link {{ request()->routeIs('guru.wali-kelas*') ? 'active' : '' }}"
                                        href="{{ route('guru.wali-kelas') }}">
                                        Kelas Binaan
                                    </a>
                                </li>
                            @endif
                        @endif
                    @endauth
                </ul>
            </div>
        </div>

        <!-- User Profile (Right) -->
        <div class="navbar-nav flex-row order-2 order-md-3 ms-auto align-items-center">
            @auth
                <div class="d-none d-sm-flex flex-column text-end me-3">
                    <span class="text-white fw-semibold lh-sm" style="font-size: 13px;">{{ auth()->user()->nama }}</span>
                    <span style="font-size: 11px; color: rgba(255, 255, 255, 0.65);">
                        {{ auth()->user()->isPiket() ? 'Guru Piket' : 'Guru Mata Pelajaran' }}
                    </span>
                </div>

                <!-- Menu avatar: profil, ganti password, dan keluar -->
                <div class="nav-item dropdown">
                    <a href="#" class="nav-link p-0 text-reset" data-bs-toggle="dropdown" aria-expanded="false"
                        aria-label="Buka menu user">
                        <div class="d-flex align-items-center justify-content-center text-white fw-bold shadow-sm overflow-hidden"
                            style="width: 38px; height: 38px; border-radius: 50%; background: #6b21a8; border: 2px solid rgba(255, 255, 255, 0.4); font-size: 13px;">
                            @if (auth()->user()->foto_profil)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(auth()->user()->foto_profil) }}"
                                    alt="" width="38" height="38"
                                    style="width: 100%; height: 100%; object-fit: cover;">
                            @else
                                {{ strtoupper(substr(auth()->user()->nama, 0, 2)) }}
                            @endif
                        </div>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2"
                        style="border-radius: 12px; min-width: 200px;">
                        <div class="px-3 py-2 border-bottom d-sm-none">
                            <div class="fw-bold text-dark">{{ auth()->user()->nama }}</div>
                            <div class="text-muted small">{{ auth()->user()->isPiket() ? 'Guru Piket' : 'Guru Pengajar' }}
                            </div>
                        </div>
                        <a href="{{ auth()->user()->isPiket() ? route('piket.profil') : route('guru.profil') }}"
                            class="dropdown-item py-2">
                            <i class="fa-regular fa-user me-2 text-muted"></i> Profil
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="{{ route('ganti-password') }}" class="dropdown-item py-2">
                            <i class="fa-solid fa-key me-2 text-muted"></i> Ganti Password
                        </a>
                        @if (auth()->user()->isPiket())
                            <div class="dropdown-divider"></div>
                            <a href="{{ route('piket.audit-log') }}" class="dropdown-item py-2">
                                <i class="fa-solid fa-clock-rotate-left me-2 text-muted"></i> Riwayat Sistem
                            </a>
                        @endif  
                        <div class="dropdown-divider"></div>
                        <form action="{{ route('logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="dropdown-item py-2 text-danger">
                                <i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Keluar
                            </button>
                        </form>
                    </div>
                </div>
            @endauth
        </div>
    </div>
</header>

<style>
    /* Navigation Pills inside Navbar */
    .nav-pill-link {
        display: inline-flex;
        align-items: center;
        padding: 7px 18px;
        border-radius: 8px;
        color: rgba(255, 255, 255, 0.85);
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.15s ease-in-out;
    }

    .nav-pill-link:hover {
        color: #ffffff;
        background: rgba(255, 255, 255, 0.12);
    }

    .nav-pill-link.active {
        color: #ffffff;
        background: var(--app-purple-light);
        font-weight: 600;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
    }
</style>
