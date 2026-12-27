<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mantenciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipo_id')->constrained('equipos')->cascadeOnDelete();
            $table->string('tipo', 30)->default('preventiva');
            $table->string('estado', 30)->default('programada');
            $table->decimal('horometro_programado', 10, 1)->nullable();
            $table->decimal('horometro_realizado', 10, 1)->nullable();
            $table->timestamp('fecha_programada')->nullable();
            $table->timestamp('fecha_realizada')->nullable();
            $table->decimal('costo', 12, 2)->nullable();
            $table->text('detalle')->nullable();
            $table->timestamps();
            $table->index(['equipo_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mantenciones');
    }
};
