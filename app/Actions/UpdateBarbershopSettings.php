<?php

namespace App\Actions;

use App\Actions\Concerns\ReplacesImages;
use App\Models\Barbershop;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * El dueño guarda los datos de su barbería (HU-05).
 * Las imágenes se achican con GD; la anterior se borra recién después de guardar.
 */
class UpdateBarbershopSettings
{
    use ReplacesImages;

    /** Tamaño máximo guardado (se mantiene la proporción). */
    public const LOGO_MAX = [512, 512];

    public const COVER_MAX = [1600, 900];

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
        $directory = 'barbershops/'.$barbershop->id;

        try {
            $this->replaceImage($barbershop, 'logo_path', $directory, 'logo', $logo, $removeLogo, self::LOGO_MAX);
            $this->replaceImage($barbershop, 'cover_path', $directory, 'cover', $cover, $removeCover, self::COVER_MAX);

            $barbershop->save();
        } catch (Throwable $e) {
            $this->discardNewImages();

            throw $e;
        }

        $this->deleteReplacedImages();

        return $barbershop;
    }
}
