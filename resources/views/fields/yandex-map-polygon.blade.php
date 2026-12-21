<div class="ym-field yandex-map-polygon-field" data-map-editor="polygon" data-validation-wrapper
     data-options="{{ json_encode($options, JSON_THROW_ON_ERROR) }}" x-data="ymPolygons" x-on:map-copied="restore()">
    <div x-ref="errors" class="form-error" role="alert" data-errors="{{ json_encode($mapErrors, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) }}"></div>
    <input type="hidden" name="{{ $sourceName }}" data-name="{{ $sourceName }}" data-level="{{ $level }}" value="{{ $sourceToken }}">
    <input type="hidden" name="{{ $fieldName }}" data-name="{{ $fieldName }}" data-level="{{ $level }}"
           x-ref="geometry" data-polygons value="{{ $geometry }}">
    @include('moonshine-yandex-maps::fields.yandex-map-polygon.control-panel')
    @include('moonshine-yandex-maps::fields.yandex-map-polygon.map-canvas')
    @include('moonshine-yandex-maps::fields.yandex-map-polygon.polygons-list')
</div>
