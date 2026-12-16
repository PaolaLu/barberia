<?php

namespace Database\Factories;

use App\Models\Barbershop;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'barbershop_id' => Barbershop::factory(),
            'name' => fake()->unique()->randomElement(['Corte', 'Corte + barba', 'Barba', 'Corte niño', 'Afeitado', 'Perfilado']).' '.fake()->unique()->numberBetween(1, 9999),
            'description' => null,
            'duration_minutes' => fake()->randomElement([20, 30, 45, 60]),
            'price' => fake()->numberBetween(5, 30) * 1000,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
