<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Datos de prueba solo en local (el seeder de demo llega en HU-14).
        if (app()->isLocal()) {
            $this->call(DevSeeder::class);
        }
    }
}
