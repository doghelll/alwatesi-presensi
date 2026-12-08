<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="alert alert-info mb-0">
            Periode aktif digunakan untuk jadwal baru. Riwayat dan jadwal dari periode sebelumnya tetap tersimpan.
        </div>
    </div>

    @if ($daftarTahunAjaran->isEmpty())
        <div class="card-body text-center text-secondary">
            Belum ada tahun ajaran. Tambahkan periode terlebih dahulu.
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-vcenter table-hover card-table mb-0">
                <thead>
                    <tr class="dm-th">
                        <th>Nama Periode</th>
                        <th>Tanggal Mulai</th>
                        <th>Tanggal Selesai</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarTahunAjaran as $tahunAjaran)
                        <tr>
                            <td class="fw-semibold">{{ $tahunAjaran->nama }}</td>
                            <td>{{ $tahunAjaran->tanggal_mulai->format('d/m/Y') }}</td>
                            <td>{{ $tahunAjaran->tanggal_selesai->format('d/m/Y') }}</td>
                            <td>
                                @if ($tahunAjaran->aktif)
                                    <span class="badge bg-green-lt text-green">Aktif</span>
                                @else
                                    <span class="badge bg-secondary-lt text-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @unless ($tahunAjaran->aktif)
                                    <form method="POST" action="{{ route('piket.master.tahun-ajaran.activate', $tahunAjaran) }}" class="d-inline" onsubmit="return confirm('Aktifkan periode ini? Jadwal baru akan menggunakan tahun ajaran ini.')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-purple">Aktifkan</button>
                                    </form>
                                @else
                                    <span class="text-secondary small">Periode saat ini</span>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="modal fade" id="createTahunAjaranModal" tabindex="-1" aria-labelledby="createTahunAjaranModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('piket.master.tahun-ajaran.store') }}">
                @csrf
                <input type="hidden" name="_form" value="tahun-ajaran-create">
                <div class="modal-header">
                    <h2 class="modal-title fs-3" id="createTahunAjaranModalLabel">Tambah Tahun Ajaran</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label" for="tahunAjaranNama">Nama periode</label>
                        <input id="tahunAjaranNama" name="nama" class="form-control" value="{{ old('nama') }}" maxlength="255" placeholder="Contoh: 2027/2028 Ganjil" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tahunAjaranMulai">Tanggal mulai</label>
                        <input id="tahunAjaranMulai" name="tanggal_mulai" type="date" class="form-control" value="{{ old('tanggal_mulai') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tahunAjaranSelesai">Tanggal selesai</label>
                        <input id="tahunAjaranSelesai" name="tanggal_selesai" type="date" class="form-control" value="{{ old('tanggal_selesai') }}" required>
                    </div>
                    <div class="col-12">
                        <span class="text-secondary small">Periode baru dibuat nonaktif. Aktifkan dari daftar setelah memastikan tanggalnya benar.</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Tahun Ajaran</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if ($errors->any() && old('_form') === 'tahun-ajaran-create')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('createTahunAjaranModal');
            if (modal) bootstrap.Modal.getOrCreateInstance(modal).show();
        });
    </script>
@endif
