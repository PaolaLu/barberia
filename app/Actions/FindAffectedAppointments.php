<?php

namespace App\Actions;

use App\Models\TimeOff;
use Illuminate\Support\Collection;

/**
 * Turnos que caen dentro de un bloqueo (HU-10), para avisar "Hay N turnos en
 * ese período". No se cancelan solos: el dueño o el barbero les avisa.
 *
 * HU-12: cuando exista `appointments`, buscar los turnos no cancelados que se
 * superponen con [starts_at, ends_at) — del barbero, o de todos los barberos
 * si el bloqueo es de toda la barbería — y devolverlos con este formato.
 */
class FindAffectedAppointments
{
    /**
     * @return Collection<int, array{when: string, customer: string, barber: string}>
     */
    public function handle(TimeOff $timeOff): Collection
    {
        return collect(); // Todavía no hay turnos (llegan en HU-12).
    }
}
