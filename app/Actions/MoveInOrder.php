<?php

namespace App\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Sube o baja un registro un lugar dentro de su lista (servicios, barberos).
 * El modelo tiene que tener `sort_order` y el global scope de barbería, así la
 * lista es solo la de la barbería actual. Renumera 1, 2, 3… en una transacción.
 */
class MoveInOrder
{
    public function handle(Model $model, string $direction): void
    {
        DB::transaction(function () use ($model, $direction) {
            $ids = $model->newQuery()
                ->orderBy('sort_order')->orderBy('id')
                ->lockForUpdate()
                ->pluck('id')->all();

            $from = array_search($model->getKey(), $ids, true);
            $to = $direction === 'up' ? $from - 1 : $from + 1;

            if ($from === false || ! isset($ids[$to])) {
                return; // ya está primero o último
            }

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            foreach ($ids as $position => $id) {
                $model->newQuery()->whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });
    }
}
