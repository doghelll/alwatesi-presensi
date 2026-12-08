@php
    $formGagal = old('_form');
    $initials = fn (string $nama) => collect(preg_split('/\s+/', trim($nama)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
@endphp

<div class="card border-0 shadow-sm" style="overflow: hidden;">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('piket.master') }}" class="row g-3 align-items-center">
            <input type="hidden" name="tab" value="murid">
            <div class="col-12 col-md-4">
                <label for="q" class="visually-hidden">Cari nama atau NIS murid</label>
                <div class="input-icon">
                    <span class="input-icon-addon"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input id="q" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama atau NIS murid...">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label for="kelas_id" class="visually-hidden">Kelas</label>
                <select id="kelas_id" name="kelas_id" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kelas</option>
                    @foreach ($daftarKelasPilihan as $k)
                        <option value="{{ $k->id }}" @selected((int) $kelasId === $k->id)>{{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="status" class="visually-hidden">Status</label>
                <select id="status" name="status" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($statusFilter === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="col-12 col-md text-md-end">
                <span class="text-secondary small">
                    <i class="fa-solid fa-user-group me-1" style="color: var(--app-purple);"></i>
                    {{ $totalMuridTersaring }} murid{{ $kelasTerpilih ? ' di '.$kelasTerpilih->nama_kelas : '' }}
                </span>
            </div>
            <div class="col-12 col-md-auto d-grid">
                <button type="submit" class="btn btn-outline-purple">Cari</button>
            </div>
        </form>
    </div>

    <form method="POST" action="{{ route('piket.master.murid.bulk') }}" id="bulkMuridForm" class="d-none border-bottom bg-light px-3 py-2">
        @csrf
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small fw-semibold text-dark"><span id="bulkMuridCount">0</span> murid dipilih</span>
            <select name="aksi" id="bulkMuridAksi" class="form-select form-select-sm bulk-select-sm" style="width:auto;" required>
                <option value="nonaktifkan">Nonaktifkan</option>
                <option value="aktifkan">Aktifkan</option>
                <option value="pindah_kelas">Pindah Kelas</option>
            </select>
            <select name="kelas_id_tujuan" id="bulkMuridKelas" class="form-select form-select-sm bulk-select-sm d-none" style="width:auto;">
                <option value="">Pilih kelas tujuan</option>
                @foreach ($daftarKelasPilihan->where('status', 'aktif') as $k)
                    <option value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-purple" onclick="return confirm('Terapkan aksi massal ke murid yang dipilih?')">Terapkan</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-vcenter table-hover card-table mb-0">
            <thead>
                <tr class="dm-th">
                    <th style="width:1%;"><input type="checkbox" class="form-check-input" id="selectAllMurid" aria-label="Pilih semua murid"></th>
                    <th>NIS</th>
                    <th>Nama Murid</th>
                    <th>Kelas</th>
                    <th>Jenis Kelamin</th>
                    <th>Nama Wali</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarMurid as $murid)
                    <tr>
                        <td><input type="checkbox" class="form-check-input murid-checkbox" name="murid_ids[]" value="{{ $murid->id }}" form="bulkMuridForm" aria-label="Pilih {{ $murid->nama }}"></td>
                        <td class="text-secondary">{{ $murid->nis }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="dm-avatar">{{ $initials($murid->nama) }}</span>
                                <span class="fw-semibold text-dark">{{ $murid->nama }}</span>
                            </div>
                        </td>
                        <td class="fw-bold">{{ $murid->kelas->nama_kelas ?? '-' }}</td>
                        <td class="text-secondary">{{ $murid->jenis_kelamin_label }}</td>
                        <td>{{ $murid->nama_wali ?: 'Belum ditentukan' }}</td>
                        <td>
                            @if ($murid->status === 'aktif')
                                <span class="badge bg-green-lt text-green">Aktif</span>
                            @else
                                <span class="badge bg-secondary-lt text-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-purple" data-bs-toggle="modal" data-bs-target="#editMurid{{ $murid->id }}">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                            </button>
                            <form method="POST" action="{{ route('piket.master.murid.status', $murid) }}" class="d-inline" onsubmit="return confirm('Ubah status murid ini? Riwayat absensinya tidak dihapus.')">
                                @csrf
                                @method('PATCH')
                                @if ($murid->status === 'aktif')
                                    <button type="submit" class="btn btn-sm btn-outline-danger-soft"><i class="fa-solid fa-ban me-1"></i> Nonaktifkan</button>
                                @else
                                    <button type="submit" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-rotate-left me-1"></i> Aktifkan</button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-5 text-center text-secondary">Tidak ada murid yang cocok dengan pencarian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <span class="text-secondary small">
            @if ($daftarMurid->total() > 0)
                Menampilkan {{ $daftarMurid->firstItem() }}–{{ $daftarMurid->lastItem() }} dari {{ $daftarMurid->total() }} murid
            @else
                Tidak ada data
            @endif
        </span>
        @if ($daftarMurid->hasPages())
            {{ $daftarMurid->links() }}
        @endif
    </div>
</div>

<style>
    .bulk-select-sm {
        height: 31px;
        padding: 0.25rem 2rem 0.25rem 0.65rem;
        font-size: 0.875rem;
        line-height: 1.5;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23475569' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 0.55rem center;
        background-size: 12px 10px;
        appearance: none;
        -webkit-appearance: none;
    }
    .murid-checkbox,
    #selectAllMurid {
        border: 2px solid #94a3b8;
        cursor: pointer;
    }
    .murid-checkbox:checked,
    #selectAllMurid:checked {
        background-color: var(--app-purple);
        border-color: var(--app-purple);
    }
    .murid-checkbox:focus,
    #selectAllMurid:focus {
        border-color: var(--app-purple);
        box-shadow: 0 0 0 0.2rem rgba(68, 20, 106, 0.2);
    }
</style>

<script>
    (function () {
        const selectAll = document.getElementById('selectAllMurid');
        const checkboxes = Array.from(document.querySelectorAll('.murid-checkbox'));
        const form = document.getElementById('bulkMuridForm');
        const countEl = document.getElementById('bulkMuridCount');
        const aksiEl = document.getElementById('bulkMuridAksi');
        const kelasEl = document.getElementById('bulkMuridKelas');

        if (!selectAll || !form) return;

        function syncBulkBar() {
            const checked = checkboxes.filter((cb) => cb.checked).length;
            countEl.textContent = checked;
            form.classList.toggle('d-none', checked === 0);
            selectAll.checked = checked > 0 && checked === checkboxes.length;
        }

        selectAll.addEventListener('change', function () {
            checkboxes.forEach((cb) => { cb.checked = selectAll.checked; });
            syncBulkBar();
        });

        checkboxes.forEach((cb) => cb.addEventListener('change', syncBulkBar));

        aksiEl.addEventListener('change', function () {
            const isPindah = this.value === 'pindah_kelas';
            kelasEl.classList.toggle('d-none', !isPindah);
            kelasEl.required = isPindah;
        });
    })();
</script>

{{-- Modal Tambah (murid === null) dan Edit per baris memakai satu template form --}}
@foreach (array_merge([null], $daftarMurid->all()) as $murid)
    @php
        $isCreate = $murid === null;
        $id = $isCreate ? 'createMuridModal' : 'editMurid'.$murid->id;
        $pakaiOld = $isCreate
            ? $formGagal === 'murid-create'
            : ($formGagal === 'murid-edit' && (string) old('murid_id') === (string) $murid->id);
        $v = fn (string $name) => $pakaiOld ? old($name) : ($murid?->{$name});
        $kelasForm = $daftarKelasPilihan->filter(fn ($k) => $k->status === 'aktif' || (! $isCreate && $k->id === $murid->kelas_id));
    @endphp
    <div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ $isCreate ? route('piket.master.murid.store') : route('piket.master.murid.update', $murid) }}">
                    @csrf
                    @unless ($isCreate) @method('PUT') <input type="hidden" name="murid_id" value="{{ $murid->id }}"> @endunless
                    <input type="hidden" name="_form" value="{{ $isCreate ? 'murid-create' : 'murid-edit' }}">
                    <div class="modal-header">
                        <h2 class="modal-title fs-3" id="{{ $id }}Label">{{ $isCreate ? 'Tambah Murid' : 'Edit '.$murid->nama }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-md-5">
                            <label class="form-label" for="{{ $id }}_nis">NIS</label>
                            <input id="{{ $id }}_nis" name="nis" class="form-control" value="{{ $v('nis') }}" maxlength="30" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="{{ $id }}_nama">Nama murid</label>
                            <input id="{{ $id }}_nama" name="nama" class="form-control" value="{{ $v('nama') }}" maxlength="255" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $id }}_kelas">Kelas</label>
                            <select id="{{ $id }}_kelas" name="kelas_id" class="form-select" required>
                                <option value="">Pilih kelas</option>
                                @foreach ($kelasForm as $k)
                                    <option value="{{ $k->id }}" @selected((string) $v('kelas_id') === (string) $k->id)>{{ $k->nama_kelas }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $id }}_jk">Jenis kelamin</label>
                            <select id="{{ $id }}_jk" name="jenis_kelamin" class="form-select" required>
                                <option value="">Pilih</option>
                                <option value="L" @selected($v('jenis_kelamin') === 'L')>Laki-laki</option>
                                <option value="P" @selected($v('jenis_kelamin') === 'P')>Perempuan</option>
                            </select>
                        </div>
                        @unless ($isCreate)
                            <div class="col-md-4">
                                <label class="form-label" for="{{ $id }}_absen">No. absen <span class="text-secondary">(opsional)</span></label>
                                <input id="{{ $id }}_absen" name="nomor_absen" type="number" min="1" max="200" class="form-control" value="{{ $v('nomor_absen') }}" placeholder="Otomatis">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="{{ $id }}_wali">Nama wali <span class="text-secondary">(opsional)</span></label>
                                <input id="{{ $id }}_wali" name="nama_wali" class="form-control" value="{{ $v('nama_wali') }}" maxlength="255">
                            </div>
                        @endunless
                        <div class="col-12">
                            <label class="form-label" for="{{ $id }}_hp">No. HP orang tua/wali <span class="text-secondary">(opsional, hanya terlihat guru piket)</span></label>
                            <input id="{{ $id }}_hp" name="no_hp_wali" class="form-control" value="{{ $v('no_hp_wali') }}" maxlength="20" placeholder="08xxxxxxxxxx">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">{{ $isCreate ? 'Simpan Murid' : 'Simpan Perubahan' }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

<div class="modal fade" id="importMuridModal" tabindex="-1" aria-labelledby="importMuridLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('piket.master.murid.import') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title fs-3" id="importMuridLabel">Impor Data Murid</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <p class="text-secondary small mb-0">
                        Unggah file <strong>CSV</strong> (dari Excel: <em>Save As → CSV</em>). Kolom wajib:
                        <code>nis, nama, kelas, jenis_kelamin, nomor_absen, nama_wali, no_hp_wali</code>.
                        NIS yang sudah ada akan diperbarui; baris bermasalah dilewati dan dilaporkan.
                    </p>
                    <a href="{{ route('piket.master.murid.template') }}" class="small fw-semibold" style="color: var(--app-purple);">
                        <i class="fa-solid fa-download me-1"></i> Unduh template CSV
                    </a>
                    <div>
                        <label for="file_impor" class="form-label">File CSV</label>
                        <input id="file_impor" type="file" name="file" accept=".csv,.txt" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Impor</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if ($errors->any() && $formGagal && str_starts_with($formGagal, 'murid-'))
    <style>
    .bulk-select-sm {
        height: 31px;
        padding: 0.25rem 2rem 0.25rem 0.65rem;
        font-size: 0.875rem;
        line-height: 1.5;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23475569' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 0.55rem center;
        background-size: 12px 10px;
        appearance: none;
        -webkit-appearance: none;
    }
    .murid-checkbox,
    #selectAllMurid {
        border: 2px solid #94a3b8;
        cursor: pointer;
    }
    .murid-checkbox:checked,
    #selectAllMurid:checked {
        background-color: var(--app-purple);
        border-color: var(--app-purple);
    }
    .murid-checkbox:focus,
    #selectAllMurid:focus {
        border-color: var(--app-purple);
        box-shadow: 0 0 0 0.2rem rgba(68, 20, 106, 0.2);
    }
</style>

<script>
        document.addEventListener('DOMContentLoaded', function () {
            const id = @json($formGagal === 'murid-edit' ? 'editMurid'.old('murid_id') : 'createMuridModal');
            const el = document.getElementById(id);
            if (el) bootstrap.Modal.getOrCreateInstance(el).show();
        });
    </script>
@endif
