<x-app-layout title="Profil Guru">
    <x-page-header title="Profil Guru" subtitle="Kelola informasi akun dan keamanan akses Anda." />

    <div class="row g-4 mx-0">
        <!-- Left Column: Summary Card -->
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm p-4 text-center" style="border-radius: 16px;">
                <!-- Avatar -->
                <div class="d-flex align-items-center justify-content-center mx-auto mb-3 shadow-sm overflow-hidden"
                     style="width: 104px; height: 104px; border-radius: 50%; background-color: var(--app-purple); color: #ffffff; font-size: 36px; font-weight: 800; border: 3px solid #f3e8ff;">
                    @if ($guru->foto_profil)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($guru->foto_profil) }}"
                             alt="Foto profil {{ $guru->nama }}"
                             width="104"
                             height="104"
                             style="width: 100%; height: 100%; object-fit: cover;">
                    @else
                        {{ strtoupper(substr($guru->nama, 0, 2)) }}
                    @endif
                </div>

                <!-- Name & Role -->
                <h2 class="fw-bold text-dark fs-2 mb-1">{{ $guru->nama }}</h2>
                <div class="text-secondary small mb-3">
                    {{ $guru->isPiket() ? 'Guru Piket' : 'Guru Mata Pelajaran' }}
                </div>

                <!-- Form unggah foto profil akun -->
                <form method="POST"
                      action="{{ route($guru->isPiket() ? 'piket.profil.photo.update' : 'guru.profil.photo.update') }}"
                      enctype="multipart/form-data"
                      class="mb-4 text-start">
                    @csrf
                    @method('PUT')

                    <label for="foto_profil" class="form-label small fw-semibold">Ganti foto profil</label>
                    <input type="file"
                           name="foto_profil"
                           id="foto_profil"
                           class="form-control form-control-sm"
                           accept=".jpg,.jpeg,.png,.webp"
                           aria-describedby="foto-profil-help"
                           required>
                    <div id="foto-profil-help" class="form-text">JPG, PNG, atau WEBP, maksimal 2 MB.</div>
                    @error('foto_profil')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    <x-button type="submit" size="sm" variant="outline-purple" class="px-3 py-1 mt-2" icon="fa-solid fa-camera">
                        Simpan Foto
                    </x-button>
                </form>

                <div class="border-top pt-3 text-start">
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-secondary small">NUPTK</span>
                        <span class="fw-semibold text-dark small">{{ $guru->nuptk ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-secondary small">Mata pelajaran</span>
                        <span class="fw-semibold text-dark small">{{ $mapelUtama }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2">
                        <span class="text-secondary small">Status akun</span>
                        <x-record-status status="aktif" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Edit Forms -->
        <div class="col-12 col-lg-8">
            <div class="d-flex flex-column gap-4">
                <!-- Card 1: Informasi Pribadi -->
                <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="d-flex align-items-center justify-content-center"
                                 style="width: 42px; height: 42px; border-radius: 10px; background-color: #f3e8ff; color: var(--app-purple); font-size: 18px;">
                                <i class="fa-regular fa-user"></i>
                            </div>
                            <div>
                                <h3 class="fw-bold text-dark mb-0 fs-3">Informasi Pribadi</h3>
                                <div class="text-secondary small">Perbarui nama yang ditampilkan di sistem.</div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route($guru->isPiket() ? 'piket.profil.update' : 'guru.profil.update') }}">
                            @csrf
                            @method('PUT')

                            <div class="row g-3 mb-4 mx-0">
                                <div class="col-12 col-md-6">
                                    <x-input name="nama" label="Nama lengkap" :value="old('nama', $guru->nama)" required />
                                </div>
                                <div class="col-12 col-md-6">
                                    <x-input name="nuptk_display" label="NUPTK" :value="$guru->nuptk ?? '-'" class="form-control bg-light" readonly disabled />
                                </div>
                            </div>

                            <div class="text-end">
                                <x-button type="submit" class="px-4" icon="fa-solid fa-check">Simpan Perubahan</x-button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Card 2: Ubah Password -->
                <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="d-flex align-items-center justify-content-center"
                                 style="width: 42px; height: 42px; border-radius: 10px; background-color: #f3e8ff; color: var(--app-purple); font-size: 18px;">
                                <i class="fa-solid fa-lock"></i>
                            </div>
                            <div>
                                <h3 class="fw-bold text-dark mb-0 fs-3">Ubah Password</h3>
                                <div class="text-secondary small">Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.</div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('ganti-password.update') }}">
                            @csrf

                            <div class="mb-3">
                                <x-input type="password" name="password_saat_ini" label="Password saat ini" placeholder="••••••••••••" required :toggle-password="true" />
                            </div>

                            <div class="row g-3 mb-4 mx-0">
                                <div class="col-12 col-md-6">
                                    <x-input type="password" name="password" label="Password baru" placeholder="••••••••••••" required :toggle-password="true" />
                                </div>
                                <div class="col-12 col-md-6">
                                    <x-input type="password" name="password_confirmation" label="Konfirmasi password baru" placeholder="••••••••••••" required :toggle-password="true" />
                                </div>
                            </div>

                            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                                <span class="text-secondary small">
                                    <i class="fa-regular fa-clock me-1"></i> Terakhir diubah baru-baru ini
                                </span>
                                <x-button type="submit" class="px-4" icon="fa-solid fa-key">Ubah Password</x-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
