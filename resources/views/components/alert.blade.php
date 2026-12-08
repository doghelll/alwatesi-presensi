@if (session('success'))
    <div class="alert alert-success alert-dismissible mb-3" role="alert">
        <div class="d-flex">
            <div>
                <i class="fa fa-check-circle me-2"></i>
            </div>
            <div>
                <h4 class="alert-title">Berhasil</h4>
                <div class="text-secondary">{{ session('success') }}</div>
            </div>
        </div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible mb-3" role="alert">
        <div class="d-flex">
            <div>
                <i class="fa fa-exclamation-circle me-2"></i>
            </div>
            <div>
                <h4 class="alert-title">Terjadi Kesalahan</h4>
                <div class="text-secondary">{{ session('error') }}</div>
            </div>
        </div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
    </div>
@endif

@if (session('warning'))
    <div class="alert alert-warning alert-dismissible mb-3" role="alert">
        <div class="d-flex">
            <div>
                <i class="fa fa-exclamation-triangle me-2"></i>
            </div>
            <div>
                <h4 class="alert-title">Peringatan</h4>
                <div class="text-secondary">{{ session('warning') }}</div>
            </div>
        </div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible mb-3" role="alert">
        <div class="d-flex">
            <div>
                <i class="fa fa-exclamation-circle me-2"></i>
            </div>
            <div>
                <h4 class="alert-title">Periksa Formulir Anda</h4>
                <ul class="mb-0 text-secondary ps-3">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
    </div>
@endif
