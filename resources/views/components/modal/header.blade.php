@props([
    'title',
    'id' => null,
])

<div class="modal-header">
    <h2 class="modal-title fs-3" @if ($id) id="{{ $id }}" @endif>{{ $title }}</h2>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
    {{ $slot }}
</div>
