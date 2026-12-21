<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Services;

use Illuminate\Database\Eloquent\Model;

final class YandexMapDataService
{
    public function getLocationData(mixed $value, string $column): ?array
    {
        if ($value instanceof Model) {
            $value = $value->getAttribute($column);
        } elseif (is_array($value) && array_key_exists($column, $value) && ! isset($value['lat'],$value['lng']) && ! isset($value['coordinates'])) {
            $value = $value[$column];
        }
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return is_array($value) ? $value : null;
    }

    /** @return array{float,float}|null */
    public function pair(mixed $pair, bool $inverted = false): ?array
    {
        if (! is_array($pair) || ! array_is_list($pair) || count($pair) !== 2) {
            return null;
        }
        [$lat,$lng] = $inverted ? array_reverse($pair) : $pair;
        if (! is_numeric($lat) || ! is_numeric($lng) || ! is_finite((float) $lat) || ! is_finite((float) $lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
            return null;
        }

        return [(float) $lat, (float) $lng];
    }

    public function getCoordinatesFromData(?array $data, bool $inverted = false): ?array
    {
        if (isset($data['lat']) || isset($data['lng'])) {
            return $this->pair([$data['lat'] ?? null, $data['lng'] ?? null], $inverted);
        }

        return $this->pair($data['coordinates'] ?? null, $inverted);
    }

    public function getBalloonDataFromStorage(?array $data, ?Model $item, array $balloonContentFields): array
    {
        $balloonData = [];
        if ($data) {
            if (isset($data['balloon_data']) && is_array($data['balloon_data'])) {
                $balloonData = array_merge($balloonData, $data['balloon_data']);
            }
            foreach ($data as $key => $value) {
                if (! array_key_exists($key, $balloonData) && ! in_array($key, ['__editor', 'lat', 'lng', 'coordinates', 'balloon_data', 'placemark_options', 'placemark_properties'], true)) {
                    $balloonData[$key] = $value;
                }
            }
        }
        if ($item instanceof Model) {
            foreach ($balloonContentFields as $key => $ref) {
                if (is_string($ref) && str_starts_with($ref, 'model.')) {
                    $field = substr($ref, 6);
                    if (! isset($balloonData[$key]) || $balloonData[$key] === '' || $balloonData[$key] === null) {
                        $balloonData[$key] = $item->{$field} ?? null;
                    }
                }
            }
        }

        return $balloonData;
    }

    public function display(mixed $value): string
    {
        if (is_array($value) && array_is_list($value) && ! array_filter($value, static fn (mixed $item): bool => ! is_scalar($item))) {
            return implode(', ', $value);
        }
        if (is_scalar($value) || $value === null) {
            return (string) $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
