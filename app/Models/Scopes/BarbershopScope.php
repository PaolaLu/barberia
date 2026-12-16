<?php

namespace App\Models\Scopes;

use App\Services\CurrentBarbershop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Filtra por la barbería actual. Si no hay barbería actual no devuelve nada
 * (falla cerrado): el superadmin usa withoutGlobalScope() a propósito, y los
 * jobs/seeders fijan la barbería con CurrentBarbershop::set().
 */
class BarbershopScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $current = app(CurrentBarbershop::class);

        if ($current->has()) {
            $builder->where($model->qualifyColumn('barbershop_id'), $current->id());

            return;
        }

        $builder->whereRaw('1 = 0');
    }
}
