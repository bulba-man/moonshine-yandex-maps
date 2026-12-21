<div x-ref="canvas" class="ym-canvas" role="region" aria-label="Яндекс Карта"
     style="width: {{ $mapWidth }}; height: {{ $mapHeight }}" x-show="!failure"></div>
<div x-show="failure" x-cloak>
    <x-moonshine::alert type="warning">
        <span role="alert" x-text="failure"></span>
        <x-moonshine::form.button x-on:click="start()">Повторить</x-moonshine::form.button>
    </x-moonshine::alert>
</div>
<p role="status" x-show="message" x-text="message" x-cloak></p>
