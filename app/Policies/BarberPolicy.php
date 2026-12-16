<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Barber;
use App\Models\User;

/** Barberos (HU-08): solo el dueño, y solo los de su barbería. */
class BarberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Owner);
    }

    public function update(User $user, Barber $barber): bool
    {
        return $user->hasRole(UserRole::Owner) && $user->barbershop_id === $barber->barbershop_id;
    }
}
