<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

final class YandexMapPolygonDataService
{
    public function getPolygonsFromValue(mixed $value, string $column): array
    {
        if (! $value) {
            return [];
        }

        if ($value instanceof Model) {
            $polygons = $value->{$column} ?? null;
        } elseif (is_array($value)) {
            $polygons = isset($value[$column]) ? $value[$column] : $value;
        } elseif (is_string($value)) {
            $polygons = $value;
        } else {
            return [];
        }

        if (! $polygons) {
            return [];
        }

        if (is_string($polygons)) {
            $polygons = json_decode($polygons, true);
        }

        if (is_array($polygons) && isset($polygons['coordinates'])) {
            return [$polygons];
        }

        return is_array($polygons) ? $polygons : [];
    }

    public function validate(mixed $value, array $original, string $path, bool $multiple, bool $editExisting): array
    {
        if (in_array($value, [null, '', false], true) && ! $original && request()->input($path) !== false) {
            return [];
        }
        if (is_string($value)) {
            $object = str_starts_with(ltrim($value), '{');
            $value = json_decode($value, true);
            if ($object && ! isset($value['coordinates'])) {
                $this->invalid($path);
            }
        }
        if (is_array($value) && isset($value['coordinates'])) {
            $value = [$value];
        }
        if (! is_array($value) || ! array_is_list($value) || (! $multiple && count($value) > 1)) {
            $this->invalid($path);
        }
        foreach ($value as $figure) {
            if (! is_array($figure) || ! $this->validFigure($figure)) {
                $this->invalid($path);
            }
        }
        if (! $editExisting) {
            $remaining = array_map($this->canonical(...), $value);
            foreach ($original as $protected) {
                $index = array_search($this->canonical($protected), $remaining, true);
                if ($index === false) {
                    throw ValidationException::withMessages([$path => 'Сохранённые полигоны нельзя изменять или удалять.']);
                }
                unset($remaining[$index]);
            }
        }

        return $value;
    }

    private function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return is_float($value) && (int) $value == $value ? (int) $value : $value;
        }
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map($this->canonical(...), $value);
    }

    private function validFigure(array $figure): bool
    {
        $rings = $figure['coordinates'] ?? null;
        if ((array_key_exists('type', $figure) && $figure['type'] !== 'Polygon') ||
            ! is_array($rings) || ! array_is_list($rings) || ! $rings) {
            return false;
        }
        $coordinates = app(YandexMapDataService::class);
        foreach ($rings as $ring) {
            if (! is_array($ring) || ! array_is_list($ring)) {
                return false;
            }
            $distinct = [];
            foreach ($ring as $vertex) {
                $point = $coordinates->pair($vertex, true);
                if (! $point) {
                    return false;
                }
                $distinct[json_encode($point, JSON_THROW_ON_ERROR)] = true;
            }
            if (count($distinct) < 3) {
                return false;
            }
        }
        foreach (['style', 'data'] as $group) {
            if (array_key_exists($group, $figure) && (! is_array($figure[$group]) || ($figure[$group] && array_is_list($figure[$group])))) {
                return false;
            }
        }
        foreach ($figure['style'] ?? [] as $name => $v) {
            if (in_array($name, ['fillColor', 'strokeColor'], true) && (! is_string($v) || ! preg_match('/^#[a-f0-9]{6}$/iD', $v))) {
                return false;
            }
            if (in_array($name, ['strokeWidth', 'fillOpacity', 'strokeOpacity'], true) &&
                (! is_numeric($v) || ! is_finite((float) $v) || $v < 0 || $v > ($name === 'strokeWidth' ? 10 : 1))) {
                return false;
            }
        }

        return true;
    }

    private function invalid(string $path): never
    {
        throw ValidationException::withMessages([$path => 'Проверьте число полигонов, стили и координаты всех контуров.']);
    }
}
