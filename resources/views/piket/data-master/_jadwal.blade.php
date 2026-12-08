@php
    $namaHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $formGagal = old('_form');
    $jamLabel = fn ($jam) => 'Jam ke-'.$jam->jam_ke;
    $jamWaktu = fn ($jam) => substr((string) $jam->jam_mulai, 0, 5).'–'.substr((string) $jam->jam_selesai, 0, 5);
@endphp

@push('styles')
    <style>
        .jd-grid { table-layout: fixed; border-collapse: separate; border-spacing: 0; min-width: 760px; }
        .jd-grid th { background: #f8fafc; font-size: 11px; text-transform: uppercase; letter-spacing: .6px; color: #64748b; text-align: center; padding: 12px 8px; border-bottom: 1px solid var(--app-card-border); }
        .jd-grid td, .jd-grid th.jd-jam { border-bottom: 1px solid var(--app-card-border); border-right: 1px solid var(--app-card-border); padding: 0; height: 58px; vertical-align: middle; }
        .jd-grid td:last-child { border-right: 0; }
        .jd-grid th.jd-jam { width: 110px; text-align: left; padding: 8px 14px; background: #f8fafc; color: #475569; font-size: 12px; text-transform: none; letter-spacing: 0; font-weight: 600; }
        .jd-grid th.jd-jam small { display: block; font-weight: 400; color: #94a3b8; font-size: 10.5px; }
        .jd-cell { display: block; width: 100%; height: 100%; min-height: 58px; padding: 8px 14px; text-align: left; background: transparent; border: 0; cursor: pointer; }
        .jd-cell:hover { background: #faf7fd; }
        .jd-cell .jd-mapel { font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.25; }
        .jd-cell .jd-sub { font-size: 11px; color: #64748b; }
        .jd-cell.jd-bentrok { background: #fef2f2; box-shadow: inset 0 0 0 2px #ef4444; }
        .jd-cell.jd-bentrok .jd-mapel { color: #dc2626; }
        .jd-badge-bentrok { float: right; background: #ef4444; color: #fff; font-size: 10px; font-weight: 700; border-radius: 6px; padding: 2px 8px; }
        .jd-add { display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; min-height: 58px; background: transparent; border: 0; color: #94a3b8; }
        .jd-add span { width: 28px; height: 28px; border-radius: 8px; background: #f1f5f9; display: inline-flex; align-items: center; justify-content: center; color: var(--app-purple); }
        .jd-add:hover span { background: var(--app-purple); color: #fff; }
    </style>
@endpush

@if (! $tahunAjaranAktif)
    <div class="card border-0 shadow-sm"><div class="card-body text-center text-secondary py-5">
        Belum ada tahun ajaran aktif, jadi jadwal belum bisa diatur. Aktifkan satu tahun ajaran terlebih dahulu.
    </div></div>
@else
    {{-- Kartu Utama Jadwal Mingguan per Kelas --}}
    <div class="card border-0 shadow-sm" style="overflow: hidden;">
        {{-- Header Filter Kelas, Info Tahun Ajaran, dan Tombol Export Excel --}}
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('piket.master') }}" class="row g-3 align-items-center">
                <input type="hidden" name="tab" value="jadwal">
                <input type="hidden" name="mode" value="kelas">
                <div class="col-12 col-md-3">
                    <label for="target" class="visually-hidden">Pilih kelas</label>
                    <select id="target" name="target" class="form-select" onchange="this.form.submit()">
                        @foreach ($pilihanTarget as $p)
                            <option value="{{ $p->id }}" @selected($targetId === $p->id)>{{ $p->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md text-md-end text-secondary small d-flex align-items-center justify-content-md-end gap-3">
                    <span>
                        <i class="fa-regular fa-calendar me-1" style="color: var(--app-purple);"></i>
                        Jadwal mingguan • {{ $tahunAjaranAktif->nama }}
                    </span>
                    <x-export-button type="excel" size="sm" :href="route('piket.master.jadwal.export')" />
                </div>
            </form>
            @if ($adaBentrok)
                <div class="text-danger small fw-semibold mt-3">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i>
                    Ada guru yang mengajar di dua kelas pada jam yang sama (ditandai merah). Jadwal tetap tersimpan, tolong periksa kembali.
                </div>
            @endif
        </div>

        {{-- Tabel Grid Jadwal Mingguan (Baris = Jam ke-, Kolom = Hari) --}}
        <div class="table-responsive">
            <table class="jd-grid w-100">
                <thead>
                    <tr>
                        <th class="jd-jam">Jam</th>
                        @foreach ($hariGrid as $hari)
                            <th>{{ $hari }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarJam as $jam)
                        <tr>
                            <th class="jd-jam" scope="row">{{ $jamLabel($jam) }}<small>{{ $jamWaktu($jam) }}</small></th>
                            @foreach ($hariGrid as $hari)
                                <td>
                                    @forelse ($grid[$hari][$jam->jam_ke] ?? [] as $jadwal)
                                        @php
                                            $payload = [
                                                'id' => $jadwal->id,
                                                'kelas_id' => $jadwal->kelas_id,
                                                'guru_id' => $jadwal->guru_id,
                                                'mata_pelajaran_id' => $jadwal->mata_pelajaran_id,
                                                'hari' => $jadwal->hari,
                                                'jam_ke' => $jadwal->jam_ke,
                                                'ruang' => $jadwal->ruang,
                                                'terkunci' => $jadwal->absensi_count > 0,
                                                'update_url' => route('piket.master.jadwal.update', $jadwal),
                                                'destroy_url' => route('piket.master.jadwal.destroy', $jadwal),
                                                'pengganti_url' => route('piket.master.jadwal.pengganti.store', $jadwal),
                                                'pengganti' => $jadwal->jadwalPengganti
                                                    ->filter(fn ($p) => $p->tanggal->gte(today()))
                                                    ->sortBy('tanggal')
                                                    ->map(fn ($p) => [
                                                        'url' => route('piket.master.jadwal.pengganti.destroy', $p),
                                                        'tanggal' => $p->tanggal->format('d/m/Y'),
                                                        'guru' => $p->guruPengganti->nama,
                                                        'alasan' => $p->alasan,
                                                    ])->values(),
                                            ];
                                        @endphp
                                        <button type="button" class="jd-cell {{ $jadwal->bentrok ? 'jd-bentrok' : '' }}" data-jadwal-open="edit" data-jadwal="{{ json_encode($payload) }}" data-bs-toggle="modal" data-bs-target="#jadwalModal">
                                            @if ($jadwal->bentrok) <span class="jd-badge-bentrok">Bentrok</span> @endif
                                            <div class="jd-mapel">{{ $jadwal->mataPelajaran->nama_mapel }}</div>
                                            <div class="jd-sub">
                                                {{ $mode === 'guru' ? $jadwal->kelas->nama_kelas : $jadwal->guru->nama }}{{ $jadwal->ruang ? ' • '.$jadwal->ruang : '' }}
                                            </div>
                                        </button>
                                    @empty
                                        <button type="button" class="jd-add" data-jadwal-open="create" data-hari="{{ $hari }}" data-jam="{{ $jam->jam_ke }}" data-bs-toggle="modal" data-bs-target="#jadwalModal" aria-label="Tambah jadwal {{ $hari }} jam ke-{{ $jam->jam_ke }}">
                                            <span><i class="fa-solid fa-plus"></i></span>
                                        </button>
                                    @endforelse
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($daftarPengganti->isNotEmpty())
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header"><h3 class="card-title mb-0" style="font-size: 15px;">Guru Pengganti Mendatang</h3></div>
            {{-- Tabel Grid Jadwal Mingguan (Baris = Jam ke-, Kolom = Hari) --}}
        <div class="table-responsive">
                <table class="table table-vcenter card-table mb-0">
                    <thead><tr class="dm-th"><th>Tanggal</th><th>Kelas</th><th>Jam</th><th>Mapel</th><th>Guru Tetap</th><th>Pengganti</th><th>Alasan</th></tr></thead>
                    <tbody>
                        @foreach ($daftarPengganti as $p)
                            <tr>
                                <td>{{ $p->tanggal->format('d/m/Y') }}</td>
                                <td class="fw-semibold">{{ $p->jadwal->kelas->nama_kelas }}</td>
                                <td>Jam ke-{{ $p->jadwal->jam_ke }}</td>
                                <td>{{ $p->jadwal->mataPelajaran->nama_mapel }}</td>
                                <td>{{ $p->jadwal->guru->nama }}</td>
                                <td class="fw-semibold">{{ $p->guruPengganti->nama }}</td>
                                <td class="text-secondary">{{ $p->alasan ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Form terpisah (dihubungkan lewat atribut form="...") supaya tidak ada form bersarang di dalam modal --}}
    <form id="jadwalDeleteForm" method="POST" action="#">
        @csrf @method('DELETE')
        <input type="hidden" name="mode" value="{{ $mode }}"><input type="hidden" name="target" value="{{ $targetId }}">
    </form>
    <form id="penggantiForm" method="POST" action="#">
        @csrf
        <input type="hidden" name="_form" value="pengganti"><input type="hidden" name="jadwal_id" id="penggantiJadwalId">
        <input type="hidden" name="mode" value="{{ $mode }}"><input type="hidden" name="target" value="{{ $targetId }}">
    </form>
    <form id="penggantiDeleteForm" method="POST" action="#">
        @csrf @method('DELETE')
        <input type="hidden" name="mode" value="{{ $mode }}"><input type="hidden" name="target" value="{{ $targetId }}">
    </form>

    <div class="modal fade" id="jadwalModal" tabindex="-1" aria-labelledby="jadwalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form id="jadwalForm" method="POST" action="{{ route('piket.master.jadwal.store') }}">
                    @csrf
                    <span id="jadwalMethod"></span>
                    <input type="hidden" name="_form" value="jadwal">
                    <input type="hidden" name="jadwal_id" id="jadwalId" value="">
                    <input type="hidden" name="mode" value="{{ $mode }}">
                    <input type="hidden" name="target" value="{{ $targetId }}">
                    <div class="modal-header">
                        <h2 class="modal-title fs-3" id="jadwalModalLabel">Tambah Jadwal</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body row g-3">
                        @if ($errors->any() && old('_form') === 'jadwal')
                            <div class="col-12">
                                <div class="alert alert-danger mb-0 small">
                                    <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-1"></i> Gagal menyimpan jadwal:</div>
                                    <ul class="mb-0 ps-3">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endif

                        <div class="col-12 d-none" id="jadwalLockNote">
                            <div class="alert alert-warning mb-0 small">
                                <i class="fa-solid fa-lock me-1"></i> Jadwal ini sudah punya data absensi: kelas, hari, dan jam ke-nya terkunci. Guru, mapel, dan ruang masih bisa diubah.
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="jd_kelas">Kelas</label>
                            <select id="jd_kelas" name="kelas_id" class="form-select @error('kelas_id') is-invalid @enderror" required>
                                <option value="">Pilih kelas</option>
                                @foreach ($daftarKelasAktif as $k) <option value="{{ $k->id }}">{{ $k->nama_kelas }}</option> @endforeach
                            </select>
                            @error('kelas_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="jd_guru">Guru pengajar</label>
                            <select id="jd_guru" name="guru_id" class="form-select @error('guru_id') is-invalid @enderror" required>
                                <option value="">Pilih guru</option>
                                @foreach ($daftarGuruAktif as $g) <option value="{{ $g->id }}">{{ $g->nama }}</option> @endforeach
                            </select>
                            @error('guru_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="jd_mapel">Mata pelajaran</label>
                            <select id="jd_mapel" name="mata_pelajaran_id" class="form-select @error('mata_pelajaran_id') is-invalid @enderror" required>
                                <option value="">Pilih mata pelajaran</option>
                                @foreach ($daftarMapelAktif as $m) <option value="{{ $m->id }}">{{ $m->nama_mapel }} ({{ $m->kode_mapel }})</option> @endforeach
                            </select>
                            @error('mata_pelajaran_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="jd_ruang">Ruang <span class="text-secondary">(opsional)</span></label>
                            <input id="jd_ruang" name="ruang" class="form-control @error('ruang') is-invalid @enderror" maxlength="50" placeholder="Contoh: Lab 1 / R. 101">
                            @error('ruang')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="jd_hari">Hari</label>
                            <select id="jd_hari" name="hari" class="form-select @error('hari') is-invalid @enderror" required>
                                <option value="">Pilih hari</option>
                                @foreach ($namaHari as $h) <option value="{{ $h }}">{{ $h }}</option> @endforeach
                            </select>
                            @error('hari')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="jd_jam">Jam pelajaran</label>
                            <select id="jd_jam" name="jam_ke" class="form-select @error('jam_ke') is-invalid @enderror" required>
                                <option value="">Pilih jam pelajaran</option>
                                @foreach ($daftarJam as $j) <option value="{{ $j->jam_ke }}">{{ $jamLabel($j) }} ({{ $jamWaktu($j) }})</option> @endforeach
                            </select>
                            @error('jam_ke')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 d-none" id="penggantiSection">
                            <hr class="my-1">
                            <h3 class="fs-4 mb-2">Guru Pengganti <span class="text-secondary fw-normal small">(berlaku untuk satu tanggal saja)</span></h3>
                            @if ($errors->any() && old('_form') === 'pengganti')
                                <div class="alert alert-danger mb-2 small">
                                    <ul class="mb-0 ps-3">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            <ul class="list-unstyled small mb-3" id="penggantiList"></ul>
                            <div class="row g-2 align-items-end">
                                <div class="col-md-3">
                                    <label class="form-label small" for="pg_tanggal">Tanggal</label>
                                    <input id="pg_tanggal" type="date" name="tanggal" form="penggantiForm" class="form-control" min="{{ today()->toDateString() }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small" for="pg_guru">Guru pengganti</label>
                                    <select id="pg_guru" name="guru_pengganti_id" form="penggantiForm" class="form-select">
                                        <option value="">Pilih guru</option>
                                        @foreach ($daftarGuruAktif as $g) <option value="{{ $g->id }}">{{ $g->nama }}</option> @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small" for="pg_alasan">Alasan</label>
                                    <input id="pg_alasan" name="alasan" form="penggantiForm" class="form-control" maxlength="255" placeholder="Opsional">
                                </div>
                                <div class="col-md-2 d-grid">
                                    <button type="submit" form="penggantiForm" class="btn btn-outline-purple">Simpan</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="submit" form="jadwalDeleteForm" id="jadwalDeleteBtn" class="btn btn-outline-danger-soft d-none" onclick="return confirm('Hapus jadwal ini?')">
                            <i class="fa-solid fa-trash me-1"></i> Hapus Jadwal
                        </button>
                        <span class="ms-auto d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" id="jadwalSubmitBtn" class="btn btn-primary">Simpan Jadwal</button>
                        </span>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            (function () {
                const modalEl = document.getElementById('jadwalModal');
                 if (typeof window.bootstrap === 'undefined' && typeof window.tabler !== 'undefined') {
                     window.bootstrap = window.tabler.bootstrap || window.tabler;
                 }

                 function getModal() {
                     const Modal = window.bootstrap?.Modal || window.tabler?.Modal || window.tabler?.bootstrap?.Modal;
                     return Modal ? Modal.getOrCreateInstance(modalEl) : null;
                 }
                const f = document.getElementById('jadwalForm');
                const mode = @json($mode);
                const target = @json($targetId);
                const storeUrl = @json(route('piket.master.jadwal.store'));
                const lockable = ['jd_kelas', 'jd_hari', 'jd_jam'];

                function setLock(locked) {
                    lockable.forEach(id => {
                        const el = document.getElementById(id);
                        if (!el) return;
                        el.style.pointerEvents = locked ? 'none' : '';
                        el.classList.toggle('bg-light', locked);
                        el.tabIndex = locked ? -1 : 0;
                    });
                    document.getElementById('jadwalLockNote').classList.toggle('d-none', !locked);
                }

                function fill(d) {
                    document.getElementById('jd_kelas').value = d.kelas_id ?? '';
                    document.getElementById('jd_guru').value = d.guru_id ?? '';
                    document.getElementById('jd_mapel').value = d.mata_pelajaran_id ?? '';
                    document.getElementById('jd_hari').value = d.hari ?? '';
                    document.getElementById('jd_jam').value = d.jam_ke ?? '';
                    document.getElementById('jd_ruang').value = d.ruang ?? '';
                }

                function renderPengganti(list) {
                    const ul = document.getElementById('penggantiList');
                    ul.innerHTML = '';
                    if (!list.length) { ul.innerHTML = '<li class="text-secondary">Belum ada guru pengganti mendatang.</li>'; return; }
                    list.forEach(p => {
                        const li = document.createElement('li');
                        li.className = 'd-flex justify-content-between align-items-center py-1 border-bottom';
                        const label = document.createElement('span');
                        label.textContent = p.tanggal + ' — ' + p.guru + (p.alasan ? ' (' + p.alasan + ')' : '');
                        const btn = document.createElement('button');
                        btn.type = 'button'; btn.className = 'btn btn-sm btn-outline-danger-soft'; btn.textContent = 'Hapus';
                        btn.addEventListener('click', () => {
                            if (!confirm('Hapus guru pengganti ini?')) return;
                            const df = document.getElementById('penggantiDeleteForm');
                            df.action = p.url; df.submit();
                        });
                        li.append(label, btn); ul.appendChild(li);
                    });
                }

                function openCreate(prefill) {
                    f.action = storeUrl;
                    document.getElementById('jadwalMethod').innerHTML = '';
                    document.getElementById('jadwalId').value = '';
                    document.getElementById('jadwalModalLabel').textContent = 'Tambah Jadwal';
                    const submitBtn = document.getElementById('jadwalSubmitBtn');
                    if (submitBtn) submitBtn.textContent = 'Simpan Jadwal';
                    document.getElementById('jadwalDeleteBtn').classList.add('d-none');
                    document.getElementById('penggantiSection').classList.add('d-none');
                    setLock(false);
                    fill(Object.assign(mode === 'guru' ? { guru_id: target } : { kelas_id: target }, prefill || {}));
                    getModal()?.show();
                }

                function openEdit(d, old) {
                    f.action = d.update_url;
                    document.getElementById('jadwalMethod').innerHTML = '<input type="hidden" name="_method" value="PUT">';
                    document.getElementById('jadwalId').value = d.id;
                    document.getElementById('jadwalModalLabel').textContent = 'Ubah Jadwal';
                    const submitBtn = document.getElementById('jadwalSubmitBtn');
                    if (submitBtn) submitBtn.textContent = 'Perbarui Jadwal';
                    document.getElementById('jadwalDeleteBtn').classList.toggle('d-none', d.terkunci);
                    document.getElementById('jadwalDeleteForm').action = d.destroy_url;
                    document.getElementById('penggantiForm').action = d.pengganti_url;
                    document.getElementById('penggantiJadwalId').value = d.id;
                    document.getElementById('penggantiSection').classList.remove('d-none');
                    renderPengganti(d.pengganti || []);
                    fill(Object.assign({}, d, old || {}));
                    setLock(d.terkunci);
                    getModal()?.show();
                }

                document.querySelectorAll('[data-jadwal-open="create"]').forEach(el => el.addEventListener('click', () => {
                    openCreate(el.dataset.hari ? { hari: el.dataset.hari, jam_ke: el.dataset.jam } : null);
                }));
                document.querySelectorAll('[data-jadwal-open="edit"]').forEach(el => el.addEventListener('click', () => {
                    openEdit(JSON.parse(el.dataset.jadwal));
                }));

                @if ($errors->any() && in_array($formGagal, ['jadwal', 'pengganti'], true))
                    const oldInput = @json(old());
                    if (oldInput.jadwal_id) {
                        const src = Array.from(document.querySelectorAll('[data-jadwal-open="edit"]'))
                            .map(el => JSON.parse(el.dataset.jadwal)).find(d => String(d.id) === String(oldInput.jadwal_id));
                        if (src) {
                            openEdit(src, @json($formGagal) === 'jadwal' ? oldInput : null);
                            if (@json($formGagal) === 'pengganti') {
                                document.getElementById('pg_tanggal').value = oldInput.tanggal || '';
                                document.getElementById('pg_guru').value = oldInput.guru_pengganti_id || '';
                                document.getElementById('pg_alasan').value = oldInput.alasan || '';
                            }
                        }
                    } else {
                        openCreate(oldInput);
                    }
                @endif
            })();
        </script>
    @endpush
@endif
