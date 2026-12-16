<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\TimeOff;
use App\Models\User;

/**
 * Bloqueos (HU-10, D-31): el dueño gestiona todos los de su barbería;
 * el barbero carga y borra solo los suyos (necesita tener ficha de barbero).
 */
class TimeOffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner) || $user->hasRole(UserRole::Barber);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Owner)
            || ($user->hasRole(UserRole::Barber) && $user->barberProfile !== null);
    }

    public function delete(User $user, TimeOff $timeOff): bool
    {
        if ($user->barbershop_id !== $timeOff->barbershop_id) {
            return false;
        }

        if ($user->hasRole(UserRole::Owner)) {
            return true;
        }

        return $user->hasRole(UserRole::Barber)
            && $timeOff->barber_id !== null
            && $timeOff->barber_id === $user->barberProfile?->id;
    }
}
