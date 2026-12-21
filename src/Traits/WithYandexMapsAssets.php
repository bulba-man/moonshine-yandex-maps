<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Traits;

use MoonShine\AssetManager\InlineCss;
use MoonShine\AssetManager\InlineJs;

trait WithYandexMapsAssets
{
    protected function getYandexMapsAssets(): array
    {
        $base = __DIR__.'/../../resources/';
        $scripts = ['yandex-maps-loader', 'yandex-map', 'yandex-map-polygon'];
        $js = implode(";\n", array_map(static fn (string $name): string => file_get_contents($base."js/$name.js"), $scripts));

        return [
            InlineCss::make(file_get_contents($base.'css/yandex-maps.css')),
            InlineJs::make($js),
        ];
    }
}
