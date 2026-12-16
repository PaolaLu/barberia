<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Horario semanal (D-08): varios tramos por día; el hueco entre tramos es el descanso
        // y un día sin filas es franco.
        Schema::create('barber_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barbershop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('barber_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // ISO: 1 = lunes … 7 = domingo
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();

            $table->index(['barber_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barber_schedules');
    }
};
