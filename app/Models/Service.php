<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBarbershop;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Servicio de una barbería (HU-07). Filtrado por barbería (global scope).
 * No se borra: se desactiva, así los turnos viejos nunca lo pierden (D-28).
 */
#[Fillable(['name', 'description', 'duration_minutes', 'price', 'is_active', 'sort_order'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use BelongsToBarbershop, HasFactory;

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'price' => 'integer', // pesos enteros (D-28); la columna es decimal(10,2)
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @param  Builder<Service>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @param  Builder<Service>  $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /** "$ 12.500" */
    protected function priceLabel(): Attribute
    {
        return Attribute::get(fn () => '$ '.number_format((int) $this->price, 0, ',', '.'));
    }

    /** "30 min" o "1 h 30 min" */
    protected function durationLabel(): Attribute
    {
        return Attribute::get(function () {
            $hours = intdiv($this->duration_minutes, 60);
            $minutes = $this->duration_minutes % 60;

            return trim(($hours ? $hours.' h ' : '').($minutes ? $minutes.' min' : ''));
        });
    }
}
