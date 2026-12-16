<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Barber;
use Illuminate\Support\Facades\DB;

/**
 * Activar / desactivar un barbero (HU-08, D-29). Desactivado no se ofrece en
 * la reserva y su usuario no puede entrar al panel; el dueño que también
 * atiende conserva su acceso.
 */
class ToggleBarberStatus
{
    public function handle(Barber $barber): Barber
    {
        DB::transaction(function () use ($barber) {
            $barber->update(['is_active' => ! $barber->is_active]);

            if ($barber->user && $barber->user->role === UserRole::Barber) {
                $barber->user->forceFill(['is_active' => $barber->is_active])->save();
            }
        });

        return $barber;
    }
}
