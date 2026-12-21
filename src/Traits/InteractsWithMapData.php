<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Traits;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\YandexMaps\Services\MapUploads;
use Throwable;

trait InteractsWithMapData
{
    protected function getApiKey(): string
    {
        return trim((string) config('moonshine_yandex_maps.api_key')) ?: trim((string) config('services.yandex.maps_api_key'));
    }

    private ?Closure $mapSource = null;

    /** @param Closure(): array<string, mixed> $source Original form values, before request data is applied. */
    public function originalMapsUsing(Closure $source): static
    {
        $this->mapSource = $source;

        return $this;
    }

    protected function resolveOnApply(): ?Closure
    {
        return fn (mixed $item, mixed $value): mixed => $this->applyMap($item, $value);
    }

    public function save(Model $item): Model
    {
        return $this->applyMap($item, $this->getRequestValue());
    }

    private function applyMap(mixed $item, mixed $value): mixed
    {
        if ($item instanceof DataWrapperContract) {
            $item = $item->getOriginal();
        }
        $original = $this->originalMap($item);
        $result = $original;
        if ($this->editable && $this->hasRequestValue()) {
            try {
                $result = $this->submittedMap($value, $original, $item);
            } catch (Throwable $error) {
                MapUploads::current()->rollback();
                throw $error;
            }
        }

        data_set($item, $this->getColumn(), $result);

        return $item;
    }

    private function mapModel(): ?Model
    {
        $item = $this->getData()?->getOriginal();

        return $item instanceof Model ? $item : null;
    }

    private function mapInputData(): array
    {
        $parts = explode('.', $this->getNameDot());
        $column = array_pop($parts);
        $sourceKey = '__map_'.$column;
        $sourcePath = implode('.', [...$parts, $sourceKey]);
        $value = $this->toValue(false);
        $row = $this->getData()?->getOriginal();
        $token = '';
        if (is_array($row) && array_key_exists($sourceKey, $row)) {
            $token = $row[$sourceKey];
        } elseif ($this->isOldValue()) {
            $token = $this->getCore()->getRequest()->getOld($sourcePath, '');
        } elseif (filled($value) && ! isset($value['__editor'])) {
            $token = $this->mapToken($value);
        }

        return [
            'fieldName' => $this->getNameAttribute(),
            'level' => max(0, substr_count($this->getNameAttribute(), '$') - 1),
            'sourceName' => $this->getDotNestedToName($sourcePath),
            'mapErrors' => collect($this->getCore()->getRequest()->getFormErrors($this->getFormName()))
                ->filter(static fn (array $messages, string $path): bool => str_ends_with('.'.$path, '.'.$column))
                ->mapWithKeys(fn (array $messages, string $path): array => [$this->getDotNestedToName($path) => $messages[0]])->all(),
            'sourceToken' => is_string($token) ? $token : '',
        ];
    }

    public function mapToken(mixed $value): string
    {
        return hash_hmac('sha256', json_encode([$this->getColumn(), $value], JSON_THROW_ON_ERROR), app('encrypter')->getKey());
    }

    private function originalMap(mixed $item): mixed
    {
        $path = $this->getRequestNameDot();
        $column = $this->getColumn();
        if ($item instanceof Model) {
            return $item->getAttribute($column);
        }
        if ($this->mapSource) {
            $source = ($this->mapSource)();
        } else {
            $parent = $this;
            while ($parent->getParent()) {
                $parent = $parent->getParent();
            }
            $source = $parent->getData()?->getOriginal();
            if ($parent === $this) {
                return data_get($source ?? ($path === $column ? $item : []), $column, $this->toValue(false));
            }
            $source ??= [$parent->getColumn() => $parent->toValue(false)];
        }

        $parts = explode('.', $path);
        array_pop($parts);
        $token = request()->input(implode('.', [...$parts, '__map_'.$column]));
        if ($token === null || $token === '') {
            return data_get($source, $path);
        }

        // Reordering changes numeric keys only. Search the same field on this owner, never the request.
        $candidates = [$source];
        foreach ($parts as $part) {
            $next = [];
            foreach ($candidates as $candidate) {
                if (ctype_digit($part)) {
                    foreach (is_iterable($candidate) ? $candidate : [] as $index => $row) {
                        if (is_int($index)) {
                            $next[] = $row;
                        }
                    }
                } else {
                    $next[] = data_get($candidate, $part);
                }
            }
            $candidates = $next;
        }
        foreach ($candidates as $row) {
            $stored = data_get($row, $column);
            if (is_string($token) && hash_equals($this->mapToken($stored), $token)) {
                return $stored;
            }
        }
        $this->invalidMap('Исходные данные карты изменились. Обновите форму.');
    }

    private function invalidMap(string $message): never
    {
        throw ValidationException::withMessages([$this->getRequestNameDot() => $message]);
    }
}
