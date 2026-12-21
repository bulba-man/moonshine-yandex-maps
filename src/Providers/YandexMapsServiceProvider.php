<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Providers;

use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\UI\LayoutContract;
use MoonShine\YandexMaps\Services\YandexMapDataService;
use MoonShine\YandexMaps\Services\YandexMapPolygonDataService;
use MoonShine\YandexMaps\Services\YandexMapSaveService;
use MoonShine\YandexMaps\Traits\WithYandexMapsAssets;

final class YandexMapsServiceProvider extends ServiceProvider
{
    use WithYandexMapsAssets;

    public function register(): void
    {
        $this->app->singleton(YandexMapDataService::class);
        $this->app->singleton(YandexMapPolygonDataService::class);
        $this->app->singleton(YandexMapSaveService::class);

        $this->mergeConfigFrom(
            __DIR__.'/../../config/moonshine_yandex_maps.php',
            'moonshine_yandex_maps'
        );
    }

    public function boot(): void
    {
        $this->app->resolving(LayoutContract::class, function (): void {
            moonshineAssets()->add($this->getYandexMapsAssets());
        });

        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'moonshine-yandex-maps');

        $this->publishes([
            __DIR__.'/../../config/moonshine_yandex_maps.php' => config_path('moonshine_yandex_maps.php'),
        ], 'moonshine-yandex-maps-config');
    }
}
