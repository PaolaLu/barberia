<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Service;
use App\Models\User;

/** Servicios (HU-07): solo el dueño, y solo los de su barbería. */
class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Owner);
    }

    public function update(User $user, Service $service): bool
    {
        return $user->hasRole(UserRole::Owner) && $user->barbershop_id === $service->barbershop_id;
    }
}
