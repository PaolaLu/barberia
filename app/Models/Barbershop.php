<?php

namespace App\Models;

use Database\Factories\BarbershopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
