<?php

namespace App\Actions\Concerns;

use App\Services\ImageResizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Reemplazar o quitar una imagen de un modelo sin perder la vieja si algo
 * falla (D-18): las nuevas se anotan para borrarlas si hay error y las
 * reemplazadas se borran recién después de guardar.
 */
trait ReplacesImages
{
    /** @var array<int, string> */
    private array $createdImages = [];

    /** @var array<int, string> */
    private array $replacedImages = [];

    /** @param  array{0: int, 1: int}  $max */
    protected function replaceImage(Model $model, string $column, string $directory, string $name, ?UploadedFile $file, bool $remove, array $max): void
    {
        if (! $file && ! $remove) {
            return;
        }

        if ($model->{$column}) {
            $this->replacedImages[] = $model->{$column};
        }

        $model->{$column} = null;

        if ($file) {
            $model->{$column} = $this->createdImages[] = app(ImageResizer::class)
                ->storeUpload($file, $directory, $name, ...$max);
        }
    }

    /** Si falló el guardado: borrar las imágenes nuevas (las viejas quedan). */
    protected function discardNewImages(): void
    {
        Storage::disk('public')->delete($this->createdImages);
        $this->createdImages = $this->replacedImages = [];
    }

    /** Con los datos guardados: borrar las imágenes reemplazadas. */
    protected function deleteReplacedImages(): void
    {
        Storage::disk('public')->delete($this->replacedImages);
        $this->createdImages = $this->replacedImages = [];
    }
}
