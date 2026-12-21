@if ($preparedFields)
    <details class="ym-settings">
        <summary>Настройки метки и балуна</summary>
        <fieldset class="ym-fields" @disabled(!$editable)>
            @foreach ($preparedFields as $editor)
                <div data-group="{{ $editor->getAttribute('data-map-group') }}" data-key="{{ $editor->getAttribute('data-map-key') }}">
                    {!! $editor->render() !!}
                </div>
            @endforeach
        </fieldset>
    </details>
@endif
