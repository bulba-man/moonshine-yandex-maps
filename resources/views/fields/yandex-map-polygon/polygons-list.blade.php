<div class="ym-actions">
    <strong>Полигонов <span x-text="figures.length"></span></strong>
    @if($editable)
        <x-moonshine::form.button x-bind:disabled="drawing || !figures.length || !figures.every((_, i) => writable(i))" x-on:click="clearAll()">Очистить</x-moonshine::form.button>
    @endif
</div>
<template x-for="(figure, index) in figures" :key="index">
    <div class="ym-actions ym-row">
        <x-moonshine::form.button x-bind:aria-pressed="selected === index" x-bind:disabled="drawing" x-on:click="select(index, true)">
            <span class="ym-dot" x-bind:style="{backgroundColor: figure.style?.fillColor || style.fillColor}"></span>
            <span x-text="figure.data?.name ?? ('Полигон ' + (index + 1))"></span>
        </x-moonshine::form.button>
        @if($editable)
            <x-moonshine::form.button x-bind:disabled="drawing || !canAdd()" x-on:click="duplicateFigure(index)">Копировать</x-moonshine::form.button>
            <x-moonshine::form.button x-bind:disabled="drawing || !writable(index)" x-on:click="removeFigure(index)">Удалить</x-moonshine::form.button>
        @endif
    </div>
</template>
