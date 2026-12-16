<?php

namespace App\Models\Concerns;

use App\Models\Barbershop;
use App\Models\Scopes\BarbershopScope;
use App\Services\CurrentBarbershop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Usar en todo modelo que tenga columna barbershop_id:
 * filtra las consultas por la barbería activa y la completa al crear.
 */
trait BelongsToBarbershop
{
    public static function bootBelongsToBarbershop(): void
    {
        static::addGlobalScope(new BarbershopScope);

        static::creating(function (Model $model) {
            $current = app(CurrentBarbershop::class);

            if ($model->barbershop_id === null && $current->has()) {
                $model->barbershop_id = $current->id();
            }
        });
    }

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }
}
