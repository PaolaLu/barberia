<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\OwnerWelcomeNotification;
use Illuminate\Support\Facades\Password;

/**
 * Manda al dueño el email para definir su contraseña. Usa el mismo token y la
 * misma pantalla que "olvidé mi contraseña" de Fortify (D-25). Crear un token
 * nuevo invalida el anterior, así que reenviar deja un solo link válido.
 */
class SendOwnerInvitation
{
    public function handle(User $owner): void
    {
        $token = Password::broker(config('fortify.passwords'))->createToken($owner);

        $owner->notify(new OwnerWelcomeNotification($token));
    }
}
