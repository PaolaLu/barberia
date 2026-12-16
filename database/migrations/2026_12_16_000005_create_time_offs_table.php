<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bloqueos de agenda (HU-10, D-31): [starts_at, ends_at), en hora local (D-10).
        Schema::create('time_offs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barbershop_id')->constrained()->cascadeOnDelete();
            // null = toda la barbería (feriado).
            $table->foreignId('barber_id')->nullable()->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason', 100)->nullable();
            $table->timestamps();

            $table->index(['barbershop_id', 'ends_at']);
            $table->index(['barber_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_offs');
    }
};
