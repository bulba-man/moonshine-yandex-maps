<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Fields;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Database\Eloquent\Model;
use MoonShine\UI\Fields\Field;
use MoonShine\UI\Fields\File;
use MoonShine\UI\Fields\Json;
use MoonShine\YandexMaps\Services\MapUploads;
use MoonShine\YandexMaps\Services\YandexMapDataService;
use MoonShine\YandexMaps\Services\YandexMapSaveService;
use MoonShine\YandexMaps\Traits\InteractsWithMapData;

/**
 * Yandex Map field for point coordinates and placemarks.
 * Supports custom balloon content, placemark options, and address copy on index.
 */
class YandexMap extends Field
{
    use InteractsWithMapData;

    protected string $view = 'moonshine-yandex-maps::fields.yandex-map';

    protected string $indexView = 'moonshine-yandex-maps::fields.yandex-map-index';

    protected array $coordinates = [55.751574, 37.573856];

    protected int $zoom = 10;

    protected string $mapHeight = '400px';

    protected string $mapWidth = '100%';

    protected bool $editable = true;

    protected string $latitudeField = 'lat';

    protected string $longitudeField = 'lng';

    protected bool $showCoordinates = true;

    protected bool $showMiniMapOnIndex = false;

    protected string $miniMapHeight = '150px';

    protected string $miniMapWidth = '250px';

    protected array $balloonContentFields = [];

    protected array $placemarkProperties = [];

    protected array $placemarkOptions = [];

    protected array $customBalloonFields = [];

    protected array $indexDisplayFields = ['address'];

    protected bool $indexShowAddressCopy = true;

    public function __construct(string $label, ?string $column = null)
    {
        parent::__construct($label, $column);
        parent::hint('Кликните на карте для установки метки местоположения');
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

    public function latitudeField(string $field): static
    {
        $this->latitudeField = $field;

        return $this;
    }

    public function longitudeField(string $field): static
    {
        $this->longitudeField = $field;

        return $this;
    }

    public function showCoordinates(bool $show = true): static
    {
        $this->showCoordinates = $show;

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

    public function balloonContent(array $contentFields): static
    {
        $this->balloonContentFields = $contentFields;

        return $this;
    }

    public function placemarkProperties(array $properties): static
    {
        $this->placemarkProperties = $properties;

        return $this;
    }

    public function placemarkOptions(array $options): static
    {
        $this->placemarkOptions = $options;

        return $this;
    }

    public function customBalloonFields(array $fields): static
    {
        $this->customBalloonFields = $fields;

        return $this;
    }

    public function indexDisplayFields(array $fields): static
    {
        $this->indexDisplayFields = $fields;

        return $this;
    }

    public function indexShowAddressCopy(bool $show = true): static
    {
        $this->indexShowAddressCopy = $show;

        return $this;
    }

    private bool $inverted = false;

    private bool $mirror = true;

    public function legacyInvertedCoordinates(bool $enabled = true): static
    {
        $this->inverted = $enabled;

        return $this;
    }

    public function mirrorCoordinates(bool $enabled = true): static
    {
        $this->mirror = $enabled;

        return $this;
    }

    private function displayPair(?array $data, ?Model $model): ?array
    {
        if ($this->mirror && $model && ! isset($data['lat']) && ! isset($data['lng']) && ! isset($data['coordinates'])) {
            return $this->dataService()->pair([$model->latitude ?? null, $model->longitude ?? null], $this->inverted);
        }

        return $this->dataService()->getCoordinatesFromData($data, $this->inverted);
    }

    private function groups(): array
    {
        $balloon = $this->balloonContentFields;
        foreach ($this->customBalloonFields as $field) {
            if ($field instanceof Field) {
                $balloon[$field->getColumn()] = $field;
            }
        }

        return [
            'balloon_data' => $balloon,
            'placemark_properties' => $this->placemarkProperties,
            'placemark_options' => $this->placemarkOptions,
        ];
    }

    public function getFormData(): array
    {
        $preview = $this->getPreviewData();
        $data = ['lat' => $preview['lat'], 'lng' => $preview['lng']];
        foreach ($this->balloonContentFields as $key => $field) {
            if ($field instanceof Field) {
                $data[$field->getColumn()] = $preview['balloonData'][$key] ?? null;
            }
        }

        return $data + $preview['balloonData'] + $preview['placemarkOptions'] + $preview['placemarkProperties'];
    }

    public function getPreviewData(): array
    {
        $value = $this->getValue();
        $model = $value instanceof Model ? $value : $this->mapModel();
        $data = $this->dataService()->getLocationData($value, $this->getColumn()) ?? [];
        $fromForm = $this->isOldValue() || isset($data['__editor']);
        $pair = $fromForm
            ? $this->dataService()->pair([$data[$this->latitudeField] ?? null, $data[$this->longitudeField] ?? null])
            : $this->displayPair($data, $model);
        $groups = [
            'balloon_data' => $this->dataService()->getBalloonDataFromStorage($data, $model, $this->balloonContentFields),
            'placemark_properties' => (array) ($data['placemark_properties'] ?? []),
            'placemark_options' => (array) ($data['placemark_options'] ?? []),
        ];
        foreach ($this->groups() as $group => $definitions) {
            foreach ($definitions as $key => $option) {
                if ($option instanceof Field) {
                    $column = $option->getColumn();
                    if ($fromForm && $option instanceof File) {
                        $remaining = $groups[$group]['hidden_'.$column] ?? null;
                        unset($groups[$group][$column]);
                        $groups[$group][$key] = $remaining;
                    } elseif ($fromForm && array_key_exists($column, $groups[$group])) {
                        $groups[$group][$key] = $groups[$group][$column];
                    }
                    if (! array_key_exists($key, $groups[$group])) {
                        $groups[$group][$key] = method_exists($option, 'getDefault') ? $option->getDefault() : null;
                    }
                } elseif (! (is_string($option) && str_starts_with($option, 'model.'))) {
                    $groups[$group][$key] ??= $option;
                }
            }
        }

        return [
            'lat' => $pair[0] ?? null,
            'lng' => $pair[1] ?? null,
            'hasCoordinates' => $pair !== null,
            'balloonData' => $groups['balloon_data'],
            'placemarkProperties' => $groups['placemark_properties'],
            'placemarkOptions' => $groups['placemark_options'],
        ];
    }

    /** @return list<Field> */
    public function getPreparedFields(): array
    {
        return $this->previewEditors($this->getPreviewData());
    }

    /** @return list<Field> */
    private function previewEditors(array $preview): array
    {
        return $this->editors([
            'balloon_data' => $preview['balloonData'],
            'placemark_properties' => $preview['placemarkProperties'],
            'placemark_options' => $preview['placemarkOptions'],
        ]);
    }

    /** @return list<Field> */
    private function editors(array $stored): array
    {
        $fields = [];
        foreach ($this->groups() as $group => $definitions) {
            foreach ($definitions as $key => $definition) {
                if (! $definition instanceof Field) {
                    continue;
                }
                $field = clone $definition;
                $column = $field->getColumn();
                $name = $this->generateNameFrom($this->getNameDot(), $group, $column);
                if ($field->getAttribute('multiple') || $field->isGroup()) {
                    $name .= '[]';
                }
                $field->setParent($this)->formName($this->getFormName())->setNameAttribute($name)
                    ->setRequestKeyPrefix($this->getRequestKeyPrefix())
                    ->customAttributes(['data-map-group' => $group, 'data-map-key' => $key])
                    ->iterableAttributes(max(0, substr_count($name, '$') - 1))
                    ->fillData([$column => $stored[$group][$key] ?? null]);
                if (! $this->editable) {
                    $field->disabled();
                }
                $fields[] = $field;
            }
        }

        return $fields;
    }

    private function submissionKey(): string
    {
        return self::class.':'.$this->getRequestNameDot();
    }

    protected function resolveBeforeApply(mixed $data): mixed
    {
        if ($this->editable && $this->hasRequestValue() && ! $this->hasOnApply()) {
            request()->attributes->set($this->submissionKey(), $this->prepareSubmission($this->getRequestValue(), $this->originalMap($data)));
        }

        return $data;
    }

    private function prepareSubmission(mixed $value, mixed $original): array
    {
        if (! is_array($value)) {
            $this->invalidMap('Передайте координаты карты.');
        }
        $result = $this->saveService()->location($value, $this->latitudeField, $this->longitudeField, $this->getRequestNameDot(), $this->inverted);
        if ($result === null) {
            return [null, []];
        }
        $stored = $this->dataService()->getLocationData($original, $this->getColumn()) ?? [];
        $result += $stored;
        $editors = [];
        foreach ($this->groups() as $group => $definitions) {
            if (isset($value[$group]) && ! is_array($value[$group])) {
                $this->invalidMap('Проверьте настройки метки.');
            }
            foreach ($definitions as $key => $option) {
                if (! $option instanceof Field && ! (is_string($option) && str_starts_with($option, 'model.'))) {
                    $result[$group][$key] = $option;
                }
            }
        }
        foreach ($this->editors($stored) as $field) {
            if (! $field->isCanApply() || $field->getAttribute('disabled') || $field->getAttribute('readonly')) {
                continue;
            }
            $column = $field->getColumn();
            $group = $field->getAttribute('data-map-group');
            $key = $field->getAttribute('data-map-key');
            $old = $stored[$group][$key] ?? null;
            if ($field instanceof File) {
                if (! isset($value['__editor']) && ! request()->has($field->getHiddenRemainingValuesKey()) && ! request()->file($field->getRequestNameDot()) && ! $field->hasRequestValue()) {
                    continue;
                }
                MapUploads::current()->prepare($field, $old);
            } elseif (! $field->hasRequestValue() && ! isset($value['__editor'])) {
                continue;
            }
            if ($field instanceof Json) {
                $this->prepareJson($field, $old);
            }
            $row = $field->beforeApply([$column => $old]);
            $editors[] = [$field, $row, $group, $key];
        }

        return [$result, $editors];
    }

    private function prepareJson(Json $json, mixed $original): void
    {
        $raw = $json->getRequestValue() ?: [];
        if (! is_array($raw)) {
            $this->invalidMap('Проверьте вложенные данные карты.');
        }
        $rows = $json->isObjectMode() ? [$raw] : $raw;
        $children = [];
        foreach ($json->getFields() as $prototype) {
            $child = clone $prototype;
            $children[] = $child;
            if (! $child instanceof Field || $child->hasOnApply()) {
                continue;
            }
            if ($child instanceof File || $child instanceof Json) {
                $prepared = [];
                foreach ($rows as $index => $row) {
                    if (! is_array($row)) {
                        $this->invalidMap('Проверьте строку вложенного поля.');
                    }
                    $path = $json->getRequestNameDot().($json->isObjectMode() ? '' : '.'.$index).'.'.$child->getColumn();
                    $old = data_get($original, ($json->isObjectMode() ? '' : $index.'.').$child->getColumn());
                    $editor = (clone $child)->setNameAttribute($this->getDotNestedToName($path))->setRequestKeyPrefix(null)->fill($old);
                    if ($editor instanceof File) {
                        MapUploads::current()->prepare($editor, $old);
                    } else {
                        $this->prepareJson($editor, $old);
                    }
                    $prepared[$path] = $editor;
                }
                $child->onApply(static fn (array $row, mixed $value, Field $field): array => $prepared[$field->getRequestNameDot()]->apply(static fn (array $data): array => $data, $row));
            } elseif ($child->resolveOnApply() === null && ! $child->getApplyClass()) {
                // Json filters "0" from the row passed to its default callback.
                $child->onApply(static fn (array $row, mixed $v, Field $field): array => data_set($row, $field->getColumn(), $v === false ? null : $v));
            }
        }
        $json->resetPreparedFields()->fields($children);
    }

    private function submittedMap(mixed $value, mixed $original, mixed $item): ?array
    {
        $attributes = request()->attributes;
        $keyName = $this->submissionKey();
        [$result, $editors] = $attributes->get($keyName) ?? $this->prepareSubmission($value, $original);
        $attributes->remove($keyName);
        $after = [];
        foreach ($editors as [$field, $row, $group, $key]) {
            $column = $field->getColumn();
            $values = $field->apply(static fn (array $data, mixed $v): array => data_set($data, $column, $v === false ? null : $v), $row);
            $result[$group][$key] = data_get($values, $column);
            $after[] = [$field, $values];
        }
        $attributes->set($keyName.':after', $after);
        if ($item instanceof Model && $this->mirror) {
            $columns = ['latitude', 'longitude'];
            if (array_diff($columns, array_keys($item->getAttributes())) === [] || $item->getConnection()->getSchemaBuilder()->hasColumns($item->getTable(), $columns)) {
                $item->latitude = $result['lat'] ?? null;
                $item->longitude = $result['lng'] ?? null;
            }
        }

        return $result;
    }

    protected function resolveAfterApply(mixed $data): mixed
    {
        MapUploads::current()->finish();
        $key = $this->submissionKey().':after';
        $after = request()->attributes->get($key, []);
        request()->attributes->remove($key);
        foreach ($after as [$field, $values]) {
            $field->afterApply($values);
        }

        return $data;
    }

    protected function resolveAfterDestroy(mixed $data): mixed
    {
        foreach ($this->getPreparedFields() as $field) {
            if ($field instanceof File) {
                $field->disableDeleteFiles();
            }
            $field->afterDestroy([$field->getColumn() => $field->toValue()]);
        }

        return $data;
    }

    protected function dataService(): YandexMapDataService
    {
        return app(YandexMapDataService::class);
    }

    protected function saveService(): YandexMapSaveService
    {
        return app(YandexMapSaveService::class);
    }

    protected function resolvePreview(): Renderable|string
    {
        $preview = $this->getPreviewData();
        $balloon = $preview['balloonData'];
        $display = [];
        foreach ($this->indexDisplayFields as $key) {
            $value = $balloon[$key] ?? null;
            if (filled($value)) {
                $display[$key] = $this->dataService()->display($value);
            }
        }

        return view($this->indexView, [
            'title' => $this->dataService()->display($balloon['title'] ?? $balloon['name'] ?? ''),
            'display' => $display,
            'copy' => $this->indexShowAddressCopy,
            'showCoordinates' => $this->showCoordinates,
            'hasCoordinates' => $preview['hasCoordinates'],
            'lat' => $preview['lat'],
            'lng' => $preview['lng'],
            'options' => $this->showMiniMapOnIndex && $preview['hasCoordinates'] ? $this->markerOptions($preview, true) : null,
            'mapHeight' => $this->miniMapHeight,
            'mapWidth' => $this->miniMapWidth,
        ])->render();
    }

    private function markerOptions(array $preview, bool $previewOnly = false): array
    {
        $options = $preview['placemarkOptions'];
        $image = $this->placemarkOptions['iconImageHref'] ?? null;
        $path = $options['iconImageHref'] ?? null;
        if ($image instanceof File && filled($path)) {
            $options['iconImageHref'] = $image->getStorageUrl((string) (is_array($path) ? reset($path) : $path));
        }

        return [
            'key' => $this->getApiKey(),
            'zoom' => $this->zoom,
            'center' => $this->coordinates,
            'editable' => ! $previewOnly && $this->editable,
            'pair' => $preview['hasCoordinates'] ? [$preview['lat'], $preview['lng']] : null,
            'balloon_data' => $preview['balloonData'],
            'placemark_properties' => $preview['placemarkProperties'],
            'placemark_options' => $options,
        ];
    }

    protected function viewData(): array
    {
        $previewData = $this->getPreviewData();
        $value = $this->toValue(false);
        $old = is_array($value) && ($this->isOldValue() || isset($value['__editor']));
        $lat = $old ? ($value[$this->latitudeField] ?? null) : $previewData['lat'];
        $lng = $old ? ($value[$this->longitudeField] ?? null) : $previewData['lng'];

        return [
            ...parent::viewData(),
            ...$this->mapInputData(),
            'options' => $this->markerOptions($previewData),
            'mapHeight' => $this->mapHeight,
            'mapWidth' => $this->mapWidth,
            'editable' => $this->editable,
            'showCoordinates' => $this->showCoordinates,
            'currentLat' => is_scalar($lat) ? $lat : null,
            'currentLng' => is_scalar($lng) ? $lng : null,
            'latitudeField' => $this->latitudeField,
            'longitudeField' => $this->longitudeField,
            'preparedFields' => $this->previewEditors($previewData),
        ];
    }
}
