<?php

namespace App\Actions;

use App\Models\Service;
use Illuminate\Support\Facades\DB;

/**
 * Sube o baja un servicio un lugar (HU-07). Renumera toda la lista de la
 * barbería (1, 2, 3…) para que el orden quede siempre limpio.
 */
class MoveService
{
    public function handle(Service $service, string $direction): void
    {
        DB::transaction(function () use ($service, $direction) {
            // El global scope limita a la barbería actual.
            $ids = Service::ordered()->lockForUpdate()->pluck('id')->all();

            $from = array_search($service->id, $ids, true);
            $to = $direction === 'up' ? $from - 1 : $from + 1;

            if ($from === false || ! isset($ids[$to])) {
                return; // ya está primero o último
            }

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            foreach ($ids as $position => $id) {
                Service::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });
    }
}
