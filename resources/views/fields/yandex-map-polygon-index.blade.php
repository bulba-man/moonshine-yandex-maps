<div class="ym-field ym-preview">
    @if ($options)
        <div x-data="ymPolygons" data-options="{{ json_encode($options, JSON_THROW_ON_ERROR) }}">
            @include('moonshine-yandex-maps::fields.yandex-map.map-canvas')
        </div>
    @endif
    @if ($figures)
        <details>
            <summary>Полигонов {{ count($figures) }}</summary>
            <ol>
                @foreach ($figures as $figure)
                    <li>{{ is_scalar($figure['data']['name'] ?? null) ? $figure['data']['name'] : 'Полигон '.$loop->iteration }}</li>
                @endforeach
            </ol>
        </details>
    @else
        <span>Нет полигонов</span>
    @endif
</div>
