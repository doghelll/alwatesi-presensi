<x-app-layout title="Ganti Password">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <x-card title="Ganti Password">
                @if (auth()->user()->harus_ganti_password)
                    <div class="alert alert-warning mb-3">
                        <i class="fa fa-info-circle me-1"></i> Anda diwajibkan mengganti password sementara sebelum dapat melanjutkan.
                    </div>
                @endif

                <form action="{{ route('ganti-password.update') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <x-input
                            type="password"
                            name="password_saat_ini"
                            label="Password Saat Ini"
                            required
                            autocomplete="current-password"
                            :toggle-password="true"
                        />
                    </div>

                    <div class="mb-3">
                        <x-input
                            type="password"
                            name="password"
                            label="Password Baru"
                            hint="Minimal 8 karakter, kombinasi huruf dan angka."
                            required
                            autocomplete="new-password"
                            :toggle-password="true"
                        />
                    </div>

                    <div class="mb-4">
                        <x-input
                            type="password"
                            name="password_confirmation"
                            label="Konfirmasi Password Baru"
                            required
                            autocomplete="new-password"
                            :toggle-password="true"
                        />
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <x-button type="submit" icon="fa fa-save">Simpan Password Baru</x-button>
                    </div>
                </form>
            </x-card>
        </div>
    </div>
</x-app-layout>
