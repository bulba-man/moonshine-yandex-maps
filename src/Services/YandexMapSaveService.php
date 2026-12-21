<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Services;

use Illuminate\Validation\ValidationException;

final class YandexMapSaveService
{
    public function __construct(private readonly YandexMapDataService $data) {}

    public function location(array $input, string $latitude, string $longitude, string $path, bool $inverted): ?array
    {
        if (array_key_exists($latitude, $input) || array_key_exists($longitude, $input)) {
            $pair = [$input[$latitude] ?? null, $input[$longitude] ?? null];
            if (array_key_exists($latitude, $input) && array_key_exists($longitude, $input) &&
                in_array($pair[0], [null, ''], true) && in_array($pair[1], [null, ''], true)) {
                return null;
            }
        } else {
            $pair = $input['coordinates'] ?? null;
        }
        $coordinates = $this->data->pair($pair);
        if ($coordinates === null) {
            throw ValidationException::withMessages([$path => 'Укажите широту от −90 до 90 и долготу от −180 до 180.']);
        }
        if ($inverted) {
            $coordinates = array_reverse($coordinates);
        }

        return ['lat' => $coordinates[0], 'lng' => $coordinates[1], 'coordinates' => $coordinates];
    }
}
