<?php

namespace App\Services;

/**
 * Barbería actual durante el request (o el job).
 *
 * - Panel: la fija SetCurrentBarbershop con la barbería del usuario logueado.
 * - Sitio público: la fija SetBarbershopFromSlug con el {slug} de la URL.
 * - Jobs y seeders: la fijan explícitamente con set().
 * - Superadmin: no tiene; usa withoutGlobalScope() solo en su panel.
 */
class CurrentBarbershop
{
    private ?int $id = null;

    public function set(?int $id): void
    {
        $this->id = $id;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function has(): bool
    {
        return $this->id !== null;
    }
}
