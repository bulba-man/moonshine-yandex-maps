<div class="ym-field ym-preview" x-data="ymAddress">
    @if (filled($title))
        <strong>{{ $title }}</strong>
    @endif
    @foreach ($display as $key=>$text)
        @continue(in_array($key,['name','title'],true) && $text===$title)
        <div class="ym-actions">
            <span>{{ $text }}</span>
            @if ($copy && $key==='address')
                <x-moonshine::form.button data-address="{{ $text }}" x-on:click.stop="copyAddress($el.dataset.address)">Копировать адрес</x-moonshine::form.button>
                <span role="status" x-text="status"></span>
            @endif
        </div>
    @endforeach
    @if ($hasCoordinates && $showCoordinates)
        <span>{{ $lat }}, {{ $lng }}</span>
    @elseif (!$hasCoordinates)
        <span>Метка не установлена</span>
    @endif
    @if ($options)
        <div x-data="ymMarker" data-options="{{ json_encode($options, JSON_THROW_ON_ERROR) }}">
            @include('moonshine-yandex-maps::fields.yandex-map.map-canvas')
        </div>
    @endif
</div>
