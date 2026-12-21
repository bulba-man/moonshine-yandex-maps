<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use MoonShine\Laravel\Applies\Fields\FileModelApply;
use MoonShine\UI\Fields\File;
use MoonShine\UI\Fields\Image;
use Throwable;

/** One journal per HTTP request. Never remove originals shared by copied rows. */
final class MapUploads
{
    /** @var list<array{string,string}> */
    private array $created = [];

    public static function current(): self
    {
        $attributes = request()->attributes;
        if (! $attributes->has(self::class)) {
            $attributes->set(self::class, new self);
        }

        return $attributes->get(self::class);
    }

    public function prepare(File $field, mixed $original): void
    {
        $field->disableDeleteFiles();
        $path = $field->getRequestNameDot();
        $hidden = request()->input($field->getHiddenRemainingValuesKey());
        $files = request()->file($path);
        if (($files !== null && $field->isMultiple() !== is_array($files)) ||
            ($hidden !== null && $field->isMultiple() !== is_array($hidden)) || (filled(request()->input($path)) && $files === null)) {
            throw ValidationException::withMessages([$path => 'Проверьте формат файла.']);
        }
        $remaining = [];
        foreach (Arr::wrap($hidden) as $reference) {
            if ($reference === null || $reference === '') {
                continue;
            }
            if (! is_string($reference) || ! in_array($reference, Arr::wrap($original), true)) {
                throw ValidationException::withMessages([$path => 'Этот файл не принадлежит карте.']);
            }
            $remaining[] = $reference;
        }
        $field->setRemainingValues(array_values(array_unique($remaining)));
        $names = [];
        foreach (Arr::wrap($files) as $file) {
            $rules = ['file', 'max:'.config('moonshine_yandex_maps.max_upload_kb', 5120)];
            if ($field instanceof Image) {
                $rules[] = 'image';
            }
            if (! $file instanceof UploadedFile || Validator::make(['upload' => $file], ['upload' => $rules])->fails() ||
                ! $field->isAllowedExtension($file->extension())) {
                throw ValidationException::withMessages([$path => 'Проверьте размер и тип файла.']);
            }
            $name = match (true) {
                $field->isKeepOriginalFileName() => $file->getClientOriginalName(),
                $field->getCustomName() !== null => ($field->getCustomName())($file, $field),
                default => $file->hashName(),
            };
            $extension = is_string($name) ? strtolower(pathinfo($name, PATHINFO_EXTENSION)) : '';
            if (! is_string($name) || $name === '' || strpbrk($name, "/\\\0:") !== false || in_array($name, ['.', '..'], true)
                || ! $field->isAllowedExtension($extension) || in_array($extension, ['php', 'phtml', 'phar', 'htaccess'], true)) {
                throw ValidationException::withMessages([$path => 'Недопустимое имя файла.']);
            }
            $names[spl_object_id($file)] = $name;
        }

        if ($field->hasOnApply()) {
            return;
        }
        $field->customName(static fn (UploadedFile $file): string => $names[spl_object_id($file)]);
        $field->onApply(function (array $data, mixed $uploads, File $editor) use ($names, $path): array {
            $disk = $editor->getDisk();
            $planned = [];
            try {
                foreach ($names as $name) {
                    $target = ltrim($editor->getDir().'/'.$name, '/');
                    if (in_array($target, $planned, true) || Storage::disk($disk)->exists($target)) {
                        throw ValidationException::withMessages([$path => 'Файл с таким именем уже существует.']);
                    }
                    $planned[] = $target;
                }
                $result = (new FileModelApply)->apply($editor)($data);
            } catch (ValidationException $error) {
                throw $error;
            } catch (Throwable $error) {
                Log::error('Yandex Maps: file write failed.');
                foreach ($planned as $target) {
                    $this->created[] = [$disk, $target];
                }
                throw ValidationException::withMessages([$path => 'Не удалось сохранить файл. Повторите попытку.']);
            }
            foreach ($planned as $target) {
                $this->created[] = [$disk, $target];
            }

            return $result;
        });
    }

    public function finish(): void
    {
        $this->created = [];
    }

    public function rollback(): void
    {
        foreach ($this->created as [$disk, $path]) {
            try {
                if (! Storage::disk($disk)->delete($path)) {
                    Log::error('Yandex Maps: file cleanup failed.');
                }
            } catch (Throwable) {
                Log::error('Yandex Maps: storage unavailable during cleanup.');
            }
        }
        $this->finish();
    }
}
