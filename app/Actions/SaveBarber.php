<?php

namespace App\Actions;

use App\Actions\Concerns\ReplacesImages;
use App\Enums\UserRole;
use App\Models\Barber;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Alta o edición de un barbero (HU-08): datos, foto, servicios y, si se
 * carga un email, su usuario `barber` con la invitación (D-25, D-29).
 */
class SaveBarber
{
    use ReplacesImages;

    public const PHOTO_MAX = [600, 600];

    public function __construct(private SendInvitation $sendInvitation) {}

    /**
     * @param  array{name: string, bio: ?string, email: ?string, services: array<int, int>}  $data
     */
    public function handle(Barber $barber, array $data, ?UploadedFile $photo = null, bool $removePhoto = false): Barber
    {
        $newUser = null;

        try {
            DB::transaction(function () use ($barber, $data, $photo, $removePhoto, &$newUser) {
                $barber->fill(['name' => $data['name'], 'bio' => $data['bio']]);

                if (! $barber->exists) {
                    $barber->is_active = true;
                    $barber->sort_order = (int) Barber::max('sort_order') + 1; // scope: barbería actual
                    $barber->save(); // necesita id para la carpeta de la foto
                }

                $this->replaceImage($barber, 'photo_path', 'barbershops/'.$barber->barbershop_id.'/barbers', 'barber-'.$barber->id, $photo, $removePhoto, self::PHOTO_MAX);

                if ($data['email'] && $barber->user_id === null) {
                    $newUser = $this->createUser($barber, $data['name'], $data['email']);
                    $barber->user()->associate($newUser);
                }

                $barber->save();
                $barber->services()->sync($data['services']);
            });
        } catch (Throwable $e) {
            $this->discardNewImages();

            throw $e;
        }

        $this->deleteReplacedImages();

        if ($newUser) {
            $this->sendInvitation->handle($newUser);
        }

        return $barber;
    }

    private function createUser(Barber $barber, string $name, string $email): User
    {
        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => Str::random(40), // la define él con el link del email
            'role' => UserRole::Barber,
            'barbershop_id' => $barber->barbershop_id,
            'is_active' => $barber->is_active,
            'email_verified_at' => null,
        ])->save();

        return $user;
    }
}
