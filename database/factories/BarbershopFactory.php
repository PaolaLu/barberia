<?php

namespace Database\Factories;

use App\Models\Barbershop;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Barbershop>
 */
class BarbershopFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Barbería '.fake()->unique()->lastName();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'primary_color' => '#C8102E',
            'is_active' => true,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
