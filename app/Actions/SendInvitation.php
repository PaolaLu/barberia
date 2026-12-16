<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Support\Facades\Password;

/**
 * Manda a un usuario nuevo (dueño o barbero) el email para definir su
 * contraseña. Usa el mismo token y la misma pantalla que "olvidé mi
 * contraseña" de Fortify (D-25). Crear un token nuevo invalida el anterior,
 * así que reenviar deja un solo link válido.
 */
class SendInvitation
{
    public function handle(User $user): void
    {
        $token = Password::broker(config('fortify.passwords'))->createToken($user);

        $user->notify(new WelcomeNotification($token));
    }
}
