<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Fields;

use Illuminate\Contracts\Support\Renderable;
use MoonShine\UI\Fields\Field;
use MoonShine\YandexMaps\Services\YandexMapPolygonDataService;
use MoonShine\YandexMaps\Traits\InteractsWithMapData;

/**
 * Yandex Map field for drawable polygons (delivery zones, districts, etc).
 * Supports GeoJSON, multiple polygons, import/export.
 */
class YandexMapPolygon extends Field
{
    use InteractsWithMapData;

    protected string $view = 'moonshine-yandex-maps::fields.yandex-map-polygon';

    protected string $indexView = 'moonshine-yandex-maps::fields.yandex-map-polygon-index';

    protected array $coordinates = [37.573856, 55.751574];

    protected int $zoom = 10;

    protected string $mapHeight = '500px';

    protected string $mapWidth = '100%';

    protected bool $editable = true;

    protected bool $showMiniMapOnIndex = false;

    protected string $miniMapHeight = '150px';

    protected string $miniMapWidth = '250px';

    protected bool $allowMultiplePolygons = true;

    protected bool $allowEditExisting = true;

    protected bool $allowImportExport = true;

    protected string $defaultPolygonColor = '#3B82F6';

    protected float $defaultPolygonOpacity = 0.3;

    protected string $defaultStrokeColor = '#1D4ED8';

    protected float $defaultStrokeWidth = 2;

    protected array $polygonColors = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'];

    protected array $polygonDataTemplates = [];

    public function __construct(string $label, ?string $column = null)
    {
        parent::__construct($label, $column);
        parent::hint('Рисуйте и редактируйте полигоны на карте. Для начала рисования нажмите "Начать рисование".');
    }

    public function coordinates(array $coordinates): static
    {
        $this->coordinates = $coordinates;

        return $this;
    }

    public function zoom(int $zoom): static
    {
        $this->zoom = $zoom;

        return $this;
    }

    public function mapHeight(string $height): static
    {
        $this->mapHeight = $height;

        return $this;
    }

    public function mapWidth(string $width): static
    {
        $this->mapWidth = $width;

        return $this;
    }

    public function editable(bool $editable = true): static
    {
        $this->editable = $editable;

        return $this;
    }

    public function showMiniMapOnIndex(bool $show = true): static
    {
        $this->showMiniMapOnIndex = $show;

        return $this;
    }

    public function miniMapHeight(string $height): static
    {
        $this->miniMapHeight = $height;

        return $this;
    }

    public function miniMapWidth(string $width): static
    {
        $this->miniMapWidth = $width;

        return $this;
    }

    public function allowMultiplePolygons(bool $allow = true): static
    {
        $this->allowMultiplePolygons = $allow;

        return $this;
    }

    public function allowEditExisting(bool $allow = true): static
    {
        $this->allowEditExisting = $allow;

        return $this;
    }

    public function allowImportExport(bool $allow = true): static
    {
        $this->allowImportExport = $allow;

        return $this;
    }

    public function defaultPolygonColor(string $color): static
    {
        $this->defaultPolygonColor = $color;

        return $this;
    }

    public function defaultPolygonOpacity(float $opacity): static
    {
        $this->defaultPolygonOpacity = $opacity;

        return $this;
    }

    public function defaultStrokeColor(string $color): static
    {
        $this->defaultStrokeColor = $color;

        return $this;
    }

    public function defaultStrokeWidth(float $width): static
    {
        $this->defaultStrokeWidth = $width;

        return $this;
    }

    public function polygonColors(array $colors): static
    {
        $this->polygonColors = $colors;

        return $this;
    }

    public function polygonDataTemplates(array $templates): static
    {
        $this->polygonDataTemplates = $templates;

        return $this;
    }

    protected function resolveBeforeApply(mixed $data): mixed
    {
        if ($this->editable && $this->hasRequestValue() && ! $this->hasOnApply()) {
            $this->submittedMap($this->getRequestValue(), $this->originalMap($data), $data);
        }

        return $data;
    }

    private function submittedMap(mixed $value, mixed $original, mixed $item): array
    {
        return $this->polygonDataService()->validate(
            $value,
            $this->polygonDataService()->getPolygonsFromValue($original, $this->getColumn()),
            $this->getRequestNameDot(),
            $this->allowMultiplePolygons,
            $this->allowEditExisting,
        );
    }

    protected function resolvePreview(): Renderable|string
    {
        $figures = $this->polygonDataService()->getPolygonsFromValue($this->getValue(), $this->getColumn());

        return view($this->indexView, [
            'figures' => $figures,
            'options' => $this->showMiniMapOnIndex && $figures ? [
                'key' => $this->getApiKey(),
                'zoom' => $this->zoom,
                'center' => $this->coordinates,
                'figures' => $figures,
                'editable' => false,
                'defaults' => $this->defaultStyle(),
            ] : null,
            'mapHeight' => $this->miniMapHeight,
            'mapWidth' => $this->miniMapWidth,
        ])->render();
    }

    private function defaultStyle(): array
    {
        return [
            'fillColor' => $this->defaultPolygonColor,
            'fillOpacity' => $this->defaultPolygonOpacity,
            'strokeColor' => $this->defaultStrokeColor,
            'strokeWidth' => $this->defaultStrokeWidth,
        ];
    }

    protected function viewData(): array
    {
        $value = $this->getValue();
        $polygons = $this->polygonDataService()->getPolygonsFromValue($value, $this->getColumn());

        return [
            ...parent::viewData(),
            'options' => [
                'key' => $this->getApiKey(),
                'zoom' => $this->zoom,
                'center' => $this->coordinates,
                'editable' => $this->editable,
                'multiple' => $this->allowMultiplePolygons,
                'editExisting' => $this->allowEditExisting,
                'exchange' => $this->allowImportExport,
                'templates' => array_values($this->polygonDataTemplates),
                'defaults' => $this->defaultStyle(),
            ],
            ...$this->mapInputData(),
            'mapHeight' => $this->mapHeight,
            'mapWidth' => $this->mapWidth,
            'editable' => $this->editable,
            'geometry' => is_string($value) && filled($value) && ! $polygons
                ? $value
                : json_encode($polygons, JSON_THROW_ON_ERROR),
            'allowImportExport' => $this->allowImportExport,
            'polygonColors' => $this->polygonColors,
            'polygonDataTemplates' => $this->polygonDataTemplates,
        ];
    }

    protected function polygonDataService(): YandexMapPolygonDataService
    {
        return app(YandexMapPolygonDataService::class);
    }
}
