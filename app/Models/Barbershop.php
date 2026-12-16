<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Scopes\BarbershopScope;
use Database\Factories\BarbershopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'name', 'slug', 'phone', 'whatsapp', 'email', 'address', 'city',
    'maps_url', 'instagram_url', 'facebook_url', 'description',
    'logo_path', 'cover_path', 'primary_color', 'opening_hours_text',
    'min_advance_minutes', 'max_advance_days', 'cancel_limit_minutes',
    'max_future_bookings_per_phone', 'slot_interval_minutes', 'is_active',
])]
class Barbershop extends Model
{
    /** @use HasFactory<BarbershopFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'opening_hours_text' => 'array',
            'min_advance_minutes' => 'integer',
            'max_advance_days' => 'integer',
            'cancel_limit_minutes' => 'integer',
            'max_future_bookings_per_phone' => 'integer',
            'slot_interval_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** URL pública del logo (o null). Relativa al host del request: anda en la compu y en el celular. */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->logo_path ? asset('storage/'.$this->logo_path) : null);
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::get(fn () => $this->cover_path ? asset('storage/'.$this->cover_path) : null);
    }

    /** Servicios (sin el global scope: la relación ya filtra por esta barbería). */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->withoutGlobalScope(BarbershopScope::class);
    }

    /** Barberos (sin el global scope: la relación ya filtra por esta barbería). */
    public function barbers(): HasMany
    {
        return $this->hasMany(Barber::class)->withoutGlobalScope(BarbershopScope::class);
    }

    /** Dueño de la barbería (el que se crea en el alta, HU-03). */
    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', UserRole::Owner);
    }

    /**
     * Slug libre a partir del nombre: "barberia-el-tano", y si ya existe
     * o está reservado, "barberia-el-tano-2", "-3"…
     */
    public static function uniqueSlugFrom(string $name): string
    {
        $base = Str::limit(Str::slug($name), 50, '') ?: 'barberia';
        $reserved = config('barberia.reserved_slugs', []);
        $slug = $base;

        for ($i = 2; in_array($slug, $reserved, true) || static::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
