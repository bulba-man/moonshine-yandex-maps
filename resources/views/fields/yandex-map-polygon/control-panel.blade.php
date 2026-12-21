@if ($editable)
    <div class="ym-actions">
        <x-moonshine::form.button class="btn-primary" x-show="!drawing" x-bind:disabled="!canAdd() || !ready" x-on:click="begin()">Начать рисование</x-moonshine::form.button>
        <x-moonshine::form.button class="btn-primary" x-show="drawing" x-cloak x-on:click="finish()">Завершить</x-moonshine::form.button>
        <x-moonshine::form.button x-show="drawing" x-cloak x-on:click="cancel()">Отменить</x-moonshine::form.button>
        <x-moonshine::form.button x-show="selected !== null" x-on:click="select(null)">Снять выделение</x-moonshine::form.button>
        @if($allowImportExport)
            <input type="file" accept=".json,application/json" hidden x-ref="importFile" x-on:change="readImport($event)">
            <x-moonshine::form.button x-on:click="$refs.importFile.click()" x-bind:disabled="drawing || !canAdd()">Импорт JSON</x-moonshine::form.button>
            <x-moonshine::form.button x-on:click="download()" x-bind:disabled="drawing || !figures.length">Экспорт JSON</x-moonshine::form.button>
        @endif
    </div>
    <details class="ym-settings">
        <summary x-text="selected === null ? 'Стиль новых полигонов' : 'Стиль выбранного полигона'"></summary>
        <fieldset x-bind:disabled="selected !== null && !writable(selected)">
            <div class="ym-fields">
                <label>Заливка <input class="form-input" type="color" x-bind:value="style.fillColor" x-on:input="paint('fillColor', $event.target.value)"></label>
                <label>Непрозрачность <output x-text="style.fillOpacity"></output>
                    <input type="range" min="0" max="1" step="0.01" x-bind:value="style.fillOpacity" x-on:input="paint('fillOpacity', +$event.target.value)">
                </label>
                <label>Обводка <input class="form-input" type="color" x-bind:value="style.strokeColor" x-on:input="paint('strokeColor', $event.target.value)"></label>
                <label>Толщина <output x-text="style.strokeWidth"></output>
                    <input type="range" min="0" max="10" x-bind:value="style.strokeWidth" x-on:input="paint('strokeWidth', +$event.target.value)">
                </label>
            </div>
            <div class="ym-actions">
                @foreach ($polygonColors as $color)
                    <x-moonshine::form.button class="ym-swatch" aria-label="Заливка {{ $color }}" style="background-color: {{ $color }}" x-on:click="paint('fillColor', $el.dataset.color)" data-color="{{ $color }}" />
                @endforeach
                @foreach ($polygonDataTemplates as $key=>$template)
                    <x-moonshine::form.button x-bind:disabled="selected === null" x-on:click="template({{ $loop->index }})">{{ $template['name'] ?? $key }}</x-moonshine::form.button>
                @endforeach
            </div>
        </fieldset>
    </details>
@endif
