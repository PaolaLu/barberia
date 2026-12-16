<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\BelongsToBarbershop;
use App\Models\Scopes\BarbershopScope;
use Database\Factories\BarberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Barbero de una barbería (HU-08). Filtrado por barbería (global scope).
 * Puede tener usuario para entrar al panel (barbero invitado o el dueño que
 * también atiende) o no tenerlo. No se borra: se desactiva (D-29).
 */
#[Fillable(['name', 'bio', 'photo_path', 'is_active', 'sort_order'])]
class Barber extends Model
{
    /** @use HasFactory<BarberFactory> */
    use BelongsToBarbershop, HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Servicios que hace. La relación ya filtra por esta barbería por la tabla pivote. */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)
            ->withoutGlobalScope(BarbershopScope::class)
            ->orderBy('sort_order')->orderBy('services.id');
    }

    /** Bloqueos propios (HU-10). Los de toda la barbería tienen barber_id null. */
    public function timeOffs(): HasMany
    {
        return $this->hasMany(TimeOff::class)->withoutGlobalScope(BarbershopScope::class);
    }

    /** Horario semanal: tramos ordenados por día y hora (HU-09). */
    public function schedules(): HasMany
    {
        return $this->hasMany(BarberSchedule::class)
            ->withoutGlobalScope(BarbershopScope::class)
            ->orderBy('weekday')->orderBy('start_time');
    }

    /**
     * Resumen por día para mostrar: "10:00 a 14:00 y 15:00 a 20:00", o null si no atiende.
     *
     * @return array<int, ?string>
     */
    public function weekSummary(): array
    {
        $byDay = $this->schedules->groupBy('weekday');

        return collect(BarberSchedule::DAYS)->map(function ($label, $day) use ($byDay) {
            $ranges = $byDay->get($day)?->map(fn ($slot) => "{$slot->start} a {$slot->end}");

            return $ranges?->isNotEmpty() ? $ranges->join(', ', ' y ') : null;
        })->all();
    }

    /** @param  Builder<Barber>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @param  Builder<Barber>  $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /** Es la ficha del dueño que también atiende. */
    public function isOwner(): bool
    {
        return $this->user?->role === UserRole::Owner;
    }

    /** Tiene usuario pero todavía no creó su contraseña. */
    public function hasPendingInvitation(): bool
    {
        return $this->user !== null && ! $this->isOwner() && $this->user->email_verified_at === null;
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->photo_path ? asset('storage/'.$this->photo_path) : null);
    }

    /** Inicial para mostrar cuando no hay foto. */
    protected function initial(): Attribute
    {
        return Attribute::get(fn () => mb_strtoupper(mb_substr($this->name, 0, 1)));
    }
}
