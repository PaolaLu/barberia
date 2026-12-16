<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Barbershop;
use App\Models\User;

class BarbershopPolicy
{
    /** Editar los datos de la barbería (HU-05): solo su dueño. */
    public function update(User $user, Barbershop $barbershop): bool
    {
        return $user->hasRole(UserRole::Owner) && $user->barbershop_id === $barbershop->id;
    }
}
