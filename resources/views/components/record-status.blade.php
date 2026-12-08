@props(['status'])

<x-badge :tone="$status === 'aktif' ? 'aktif' : 'secondary'" {{ $attributes }}>
    {{ $status === 'aktif' ? 'Aktif' : 'Nonaktif' }}
</x-badge>
