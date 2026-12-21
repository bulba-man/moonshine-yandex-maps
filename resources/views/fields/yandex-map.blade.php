<div class="ym-field yandex-map-field" data-validation-wrapper data-map-editor="marker"
     data-options="{{ json_encode($options, JSON_THROW_ON_ERROR) }}" x-data="ymMarker"
     x-on:map-copied="restore()" x-on:input="settingsChanged($event)" x-on:change="settingsChanged($event)">
    <span data-validation-field="{{ $fieldName }}" x-ref="validation"></span>
    <div x-ref="errors" class="form-error" role="alert" data-errors="{{ json_encode($mapErrors, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) }}"></div>
    <input type="hidden" name="{{ $sourceName }}" data-name="{{ $sourceName }}" data-level="{{ $level }}" value="{{ $sourceToken }}">
    @foreach(['lat'=>[$latitudeField,$currentLat],'lng'=>[$longitudeField,$currentLng],'editor'=>['__editor',1]] as $role=>[$column,$value])
        <input type="hidden" name="{{ $fieldName }}[{{ $column }}]" data-name="{{ $fieldName }}[{{ $column }}]"
               data-level="{{ $level }}" data-coordinate="{{ $role }}" value="{{ $value }}">
    @endforeach
    @include('moonshine-yandex-maps::fields.yandex-map.map-canvas')
    @if($showCoordinates || $editable)
        <div class="ym-actions">
            @if($showCoordinates)
                <output aria-live="polite" x-text="pair ? pair.join(', ') : 'Метка не установлена'"></output>
            @endif
            @if($editable)
                <x-moonshine::form.button x-on:click="setPoint(null)" x-bind:disabled="!pair">Убрать метку</x-moonshine::form.button>
            @endif
        </div>
    @endif
    @include('moonshine-yandex-maps::fields.yandex-map.settings-panel')
</div>
