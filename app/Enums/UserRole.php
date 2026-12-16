<?php

namespace App\Enums;

enum UserRole: string
{
    /** Dueño del sistema: administra todas las barberías. No pertenece a ninguna. */
    case Superadmin = 'superadmin';

    /** Dueño de la barbería: configura todo y ve la agenda completa. */
    case Owner = 'owner';

    /** Barbero: solo ve su propia agenda. */
    case Barber = 'barber';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Owner => 'Dueño',
            self::Barber => 'Barbero',
        };
    }
}
