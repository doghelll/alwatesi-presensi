@props([
    'headers' => [],
])

<div class="table-responsive">
    <table {{ $attributes->merge(['class' => 'table table-vcenter table-hover card-table mb-0']) }}>
        @if (count($headers) > 0)
            <thead>
                <tr class="app-th">
                    @foreach ($headers as $header)
                        @if (is_array($header))
                            <th class="{{ $header['class'] ?? '' }}" @if (! empty($header['style'])) style="{{ $header['style'] }}" @endif>
                                {{ $header['label'] }}
                            </th>
                        @else
                            <th>{{ $header }}</th>
                        @endif
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
