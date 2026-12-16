<?php

namespace App\Actions;

use App\Models\Barbershop;
use App\Services\ImageResizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * El dueño guarda los datos de su barbería (HU-05).
 * Las imágenes se achican con GD; al reemplazarlas o quitarlas se borra la anterior.
 */
class UpdateBarbershopSettings
{
    /** Tamaño máximo guardado (se mantiene la proporción). */
    public const LOGO_MAX = [512, 512];

    public const COVER_MAX = [1600, 900];

    public function __construct(private ImageResizer $images) {}

    /**
     * @param  array<string, mixed>  $data  solo los campos de UpdateBarbershopSettingsRequest::FIELDS
     */
    public function handle(
        Barbershop $barbershop,
        array $data,
        ?UploadedFile $logo = null,
        ?UploadedFile $cover = null,
        bool $removeLogo = false,
        bool $removeCover = false,
    ): Barbershop {
        $barbershop->fill($data);

        $created = [];
        $toDelete = [];

        try {
            $this->replaceImage($barbershop, 'logo_path', 'logo', $logo, $removeLogo, self::LOGO_MAX, $created, $toDelete);
            $this->replaceImage($barbershop, 'cover_path', 'cover', $cover, $removeCover, self::COVER_MAX, $created, $toDelete);

            $barbershop->save();
        } catch (Throwable $e) {
            // Si algo falla, se borran las imágenes nuevas y las viejas quedan como estaban.
            Storage::disk('public')->delete($created);

            throw $e;
        }

        // Recién con los datos guardados se borran las imágenes reemplazadas.
        Storage::disk('public')->delete($toDelete);

        return $barbershop;
    }

    /**
     * @param  array{0: int, 1: int}  $max
     * @param  array<int, string>  $created
     * @param  array<int, string>  $toDelete
     */
    private function replaceImage(Barbershop $barbershop, string $column, string $name, ?UploadedFile $file, bool $remove, array $max, array &$created, array &$toDelete): void
    {
        if (! $file && ! $remove) {
            return;
        }

        if ($barbershop->{$column}) {
            $toDelete[] = $barbershop->{$column};
        }

        $barbershop->{$column} = null;

        if ($file) {
            $barbershop->{$column} = $created[] = $this->images->storeUpload($file, 'barbershops/'.$barbershop->id, $name, ...$max);
        }
    }
}
