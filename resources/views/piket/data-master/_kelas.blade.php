<div class="card border-0 shadow-sm" style="overflow: hidden;">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('piket.master') }}" class="row g-3 align-items-center">
            <input type="hidden" name="tab" value="kelas">
            <div class="col-12 col-md-6">
                <label for="q" class="visually-hidden">Cari kelas atau wali kelas</label>
                <div class="input-icon">
                    <span class="input-icon-addon">
                        <i class="fa-solid fa-magnifying-glass text-muted"></i>
                    </span>
                    <input id="q"
                           type="search"
                           name="q"
                           value="{{ $search }}"
                           class="form-control"
                           placeholder="Cari nama kelas atau wali kelas...">
                </div>
            </div>
            <div class="col-12 col-md text-md-end">
                <span class="text-secondary small">{{ $jumlahKelasAktif }} kelas aktif</span>
            </div>
            <div class="col-12 col-md-auto d-grid">
                <button type="submit" class="btn btn-outline-purple">Cari</button>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-vcenter table-hover card-table mb-0">
            <thead>
                <tr style="background-color: #f8fafc; font-size: 11px; text-transform: uppercase; letter-spacing: 0.6px; color: #64748b;">
                    <th>Nama Kelas</th>
                    <th>Wali Kelas</th>
                    <th>Jumlah Murid</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarKelas as $kelas)
                    <tr>
                        <td class="fw-semibold text-dark">{{ $kelas->nama_kelas }}</td>
                        <td>{{ $kelas->waliKelas->nama ?? 'Belum ditentukan' }}</td>
                        <td>{{ $kelas->murid_aktif_count }} murid</td>
                        <td>
                            @if ($kelas->status === 'aktif')
                                <span class="badge bg-green-lt text-green">Aktif</span>
                            @else
                                <span class="badge bg-secondary-lt text-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button"
                                    class="btn btn-sm btn-outline-purple"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editKelas{{ $kelas->id }}">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                            </button>
                            <form method="POST"
                                  action="{{ route('piket.master.kelas.status', $kelas) }}"
                                  class="d-inline"
                                  onsubmit="return confirm('Ubah status kelas ini?')">
                                @csrf
                                @method('PATCH')
                                @if ($kelas->status === 'aktif')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fa-solid fa-ban me-1"></i> Nonaktifkan
                                    </button>
                                @else
                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                        <i class="fa-solid fa-rotate-left me-1"></i> Aktifkan
                                    </button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-5 text-center text-secondary">
                            Tidak ada kelas yang cocok dengan pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($daftarKelas->hasPages())
        <div class="card-footer">
            {{ $daftarKelas->links() }}
        </div>
    @endif
</div>

<div class="modal fade" id="createKelasModal" tabindex="-1" aria-labelledby="createKelasModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('piket.master.kelas.store') }}">
                @csrf
                <input type="hidden" name="_form" value="kelas-create">
                <div class="modal-header">
                    <h2 class="modal-title fs-3" id="createKelasModalLabel">Tambah Kelas</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label for="create_nama_kelas" class="form-label">Nama kelas</label>
                        <input id="create_nama_kelas"
                               name="nama_kelas"
                               class="form-control"
                               value="{{ old('_form') === 'kelas-create' ? old('nama_kelas') : '' }}"
                               maxlength="255"
                               required>
                    </div>
                    <div>
                        <label for="create_tingkat" class="form-label">Tingkat</label>
                        <select id="create_tingkat" name="tingkat" class="form-select" required>
                            <option value="">Pilih tingkat</option>
                            @foreach (['10', '11', '12'] as $tingkat)
                                <option value="{{ $tingkat }}" @selected(old('_form') === 'kelas-create' && old('tingkat') === $tingkat)>
                                    {{ $tingkat }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="create_wali_kelas_id" class="form-label">Wali kelas <span class="text-secondary">(opsional)</span></label>
                        <select id="create_wali_kelas_id" name="wali_kelas_id" class="form-select">
                            <option value="">Belum ditentukan</option>
                            @foreach ($daftarWaliKelas as $waliKelas)
                                <option value="{{ $waliKelas->id }}" @selected(old('_form') === 'kelas-create' && (string) old('wali_kelas_id') === (string) $waliKelas->id)>
                                    {{ $waliKelas->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Kelas</button>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach ($daftarKelas as $kelas)
    @php
        $isFailedEdit = old('_form') === 'kelas-edit' && (string) old('kelas_id') === (string) $kelas->id;
    @endphp
    <div class="modal fade" id="editKelas{{ $kelas->id }}" tabindex="-1" aria-labelledby="editKelasLabel{{ $kelas->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('piket.master.kelas.update', $kelas) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="kelas-edit">
                    <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
                    <div class="modal-header">
                        <h2 class="modal-title fs-3" id="editKelasLabel{{ $kelas->id }}">Edit {{ $kelas->nama_kelas }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body d-flex flex-column gap-3">
                        <div>
                            <label for="edit_nama_kelas{{ $kelas->id }}" class="form-label">Nama kelas</label>
                            <input id="edit_nama_kelas{{ $kelas->id }}"
                                   name="nama_kelas"
                                   class="form-control"
                                   value="{{ $isFailedEdit ? old('nama_kelas') : $kelas->nama_kelas }}"
                                   maxlength="255"
                                   required>
                        </div>
                        <div>
                            <label for="edit_tingkat{{ $kelas->id }}" class="form-label">Tingkat</label>
                            <select id="edit_tingkat{{ $kelas->id }}" name="tingkat" class="form-select" required>
                                @foreach (['10', '11', '12'] as $tingkat)
                                    <option value="{{ $tingkat }}" @selected(($isFailedEdit ? old('tingkat') : $kelas->tingkat) === $tingkat)>
                                        {{ $tingkat }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="edit_wali_kelas_id{{ $kelas->id }}" class="form-label">Wali kelas <span class="text-secondary">(opsional)</span></label>
                            <select id="edit_wali_kelas_id{{ $kelas->id }}" name="wali_kelas_id" class="form-select">
                                <option value="">Belum ditentukan</option>
                                @foreach ($daftarWaliKelas as $waliKelas)
                                    <option value="{{ $waliKelas->id }}"
                                            @selected((string) ($isFailedEdit ? old('wali_kelas_id') : $kelas->wali_kelas_id) === (string) $waliKelas->id)>
                                        {{ $waliKelas->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

@if ($errors->any() && old('_form'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const formType = @json(old('_form'));
            const classId = @json(old('kelas_id'));
            const modalId = formType === 'kelas-edit' ? `editKelas${classId}` : 'createKelasModal';
            const modalElement = document.getElementById(modalId);

            if (modalElement) {
                bootstrap.Modal.getOrCreateInstance(modalElement).show();
            }
        });
    </script>
@endif
