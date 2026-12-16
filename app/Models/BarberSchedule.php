<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBarbershop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un tramo de trabajo de un barbero en un día de la semana (HU-09, D-08).
 * Filtrado por barbería (global scope).
 */
#[Fillable(['weekday', 'start_time', 'end_time'])]
class BarberSchedule extends Model
{
    use BelongsToBarbershop;

    /** Días ISO (1 = lunes). */
    public const DAYS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    public const WEEKDAYS = [1, 2, 3, 4, 5];

    /** Tramos por día como máximo (D-30). */
    public const MAX_SLOTS = 4;

    protected function casts(): array
    {
        return ['weekday' => 'integer'];
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    /** Hora de inicio como HH:MM. */
    protected function start(): Attribute
    {
        return Attribute::get(fn () => substr((string) $this->start_time, 0, 5));
    }

    /** Hora de fin como HH:MM. */
    protected function end(): Attribute
    {
        return Attribute::get(fn () => substr((string) $this->end_time, 0, 5));
    }
}
