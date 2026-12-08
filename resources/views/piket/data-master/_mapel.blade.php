@php $formGagal = old('_form'); @endphp

<div class="card border-0 shadow-sm" style="overflow: hidden;">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('piket.master') }}" class="row g-3 align-items-center">
            <input type="hidden" name="tab" value="mapel">
            <div class="col-12 col-md-5">
                <label for="q" class="visually-hidden">Cari kode atau nama mata pelajaran</label>
                <div class="input-icon">
                    <span class="input-icon-addon"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input id="q" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari kode atau nama mata pelajaran...">
                </div>
            </div>
            <div class="col-12 col-md text-md-end">
                <span class="text-secondary small">{{ $jumlahMapelAktif }} mata pelajaran aktif</span>
            </div>
            <div class="col-12 col-md-auto d-grid">
                <button type="submit" class="btn btn-outline-purple">Cari</button>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-vcenter table-hover card-table mb-0">
            <thead>
                <tr class="dm-th">
                    <th>Kode</th>
                    <th>Nama Mapel</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarMapel as $mapel)
                    <tr>
                        <td class="fw-bold" style="color: var(--app-purple);">{{ $mapel->kode_mapel }}</td>
                        <td class="fw-semibold text-dark">{{ $mapel->nama_mapel }}</td>
                        <td>
                            @if ($mapel->status === 'aktif')
                                <span class="badge bg-green-lt text-green">Aktif</span>
                            @else
                                <span class="badge bg-secondary-lt text-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-purple" data-bs-toggle="modal" data-bs-target="#editMapel{{ $mapel->id }}">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                            </button>
                            <form method="POST" action="{{ route('piket.master.mapel.status', $mapel) }}" class="d-inline" onsubmit="return confirm('Ubah status mata pelajaran ini?')">
                                @csrf
                                @method('PATCH')
                                @if ($mapel->status === 'aktif')
                                    <button type="submit" class="btn btn-sm btn-outline-danger-soft"><i class="fa-solid fa-ban me-1"></i> Nonaktifkan</button>
                                @else
                                    <button type="submit" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-rotate-left me-1"></i> Aktifkan</button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-5 text-center text-secondary">Tidak ada mata pelajaran yang cocok dengan pencarian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <span class="text-secondary small">
            @if ($daftarMapel->total() > 0)
                Menampilkan {{ $daftarMapel->firstItem() }}–{{ $daftarMapel->lastItem() }} dari {{ $daftarMapel->total() }} mata pelajaran
            @else
                Tidak ada data
            @endif
        </span>
        @if ($daftarMapel->hasPages())
            {{ $daftarMapel->links() }}
        @endif
    </div>
</div>

@foreach (array_merge([null], $daftarMapel->all()) as $mapel)
    @php
        $isCreate = $mapel === null;
        $id = $isCreate ? 'createMapelModal' : 'editMapel'.$mapel->id;
        $pakaiOld = $isCreate
            ? $formGagal === 'mapel-create'
            : ($formGagal === 'mapel-edit' && (string) old('mapel_id') === (string) $mapel->id);
        $v = fn (string $name) => $pakaiOld ? old($name) : ($mapel?->{$name});
    @endphp
    <div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ $isCreate ? route('piket.master.mapel.store') : route('piket.master.mapel.update', $mapel) }}">
                    @csrf
                    @unless ($isCreate) @method('PUT') <input type="hidden" name="mapel_id" value="{{ $mapel->id }}"> @endunless
                    <input type="hidden" name="_form" value="{{ $isCreate ? 'mapel-create' : 'mapel-edit' }}">
                    <div class="modal-header">
                        <h2 class="modal-title fs-3" id="{{ $id }}Label">{{ $isCreate ? 'Tambah Mata Pelajaran' : 'Edit '.$mapel->nama_mapel }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body d-flex flex-column gap-3">
                        <div>
                            <label class="form-label" for="{{ $id }}_kode">Kode mapel</label>
                            <input id="{{ $id }}_kode" name="kode_mapel" class="form-control" value="{{ $v('kode_mapel') }}" maxlength="20" placeholder="MAT-10" style="text-transform: uppercase;" required>
                        </div>
                        <div>
                            <label class="form-label" for="{{ $id }}_nama">Nama mata pelajaran</label>
                            <input id="{{ $id }}_nama" name="nama_mapel" class="form-control" value="{{ $v('nama_mapel') }}" maxlength="255" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">{{ $isCreate ? 'Simpan Mapel' : 'Simpan Perubahan' }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

@if ($errors->any() && $formGagal && str_starts_with($formGagal, 'mapel-'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const id = @json($formGagal === 'mapel-edit' ? 'editMapel'.old('mapel_id') : 'createMapelModal');
            const el = document.getElementById(id);
            if (el) bootstrap.Modal.getOrCreateInstance(el).show();
        });
    </script>
@endif
