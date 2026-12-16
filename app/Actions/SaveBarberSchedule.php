<?php

namespace App\Actions;

use App\Models\Barber;
use App\Models\BarberSchedule;
use Illuminate\Support\Facades\DB;

/**
 * Guarda el horario semanal completo de un barbero (HU-09, D-30): reemplaza
 * todos sus tramos en una transacción, así nunca quedan tramos sueltos.
 */
class SaveBarberSchedule
{
    /**
     * @param  array<int, array<int, array{start: string, end: string}>>  $week  día ISO => tramos
     */
    public function handle(Barber $barber, array $week): void
    {
        DB::transaction(function () use ($barber, $week) {
            Barber::whereKey($barber->id)->lockForUpdate()->first();

            BarberSchedule::withoutGlobalScopes()->where('barber_id', $barber->id)->delete();

            foreach ($week as $day => $slots) {
                foreach ($slots as $slot) {
                    (new BarberSchedule)->forceFill([
                        'barbershop_id' => $barber->barbershop_id,
                        'barber_id' => $barber->id,
                        'weekday' => $day,
                        'start_time' => $slot['start'].':00',
                        'end_time' => $slot['end'].':00',
                    ])->save();
                }
            }
        });

        $barber->unsetRelation('schedules');
    }
}
