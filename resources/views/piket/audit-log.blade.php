<x-app-layout title="Audit Log">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h1 class="page-title fw-extrabold mb-1" style="font-size: 26px; color: #0f172a;">Audit Log</h1>
            <p class="text-secondary small mb-0">Riwayat perubahan penting pada absensi, data master, dan jadwal.</p>
        </div>
        <form method="GET" action="{{ route('piket.audit-log') }}" class="d-flex gap-2">
            <select name="kategori" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                <option value="absensi" @selected($kategori === 'absensi')>Absensi</option>
                <option value="data_master" @selected($kategori === 'data_master')>Data Master</option>
                <option value="jadwal" @selected($kategori === 'jadwal')>Jadwal</option>
            </select>
        </form>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="small text-secondary text-uppercase">Waktu</th>
                        <th class="small text-secondary text-uppercase">Pelaku</th>
                        <th class="small text-secondary text-uppercase">Kategori</th>
                        <th class="small text-secondary text-uppercase">Aksi</th>
                        <th class="small text-secondary text-uppercase">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="small text-secondary text-nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="small fw-semibold">{{ $log->guru?->nama ?? 'Sistem' }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $log->kategori }}</span>
                            </td>
                            <td class="small text-secondary">{{ $log->aksi }}</td>
                            <td class="small">{{ $log->keterangan }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-4 small">Belum ada catatan audit log.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer bg-white border-top-0 py-3">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
