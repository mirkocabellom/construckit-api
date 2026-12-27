<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cargas_combustible', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipo_id')->constrained('equipos')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fecha_carga');
            $table->decimal('litros', 8, 2);
            $table->decimal('costo_total', 12, 2)->nullable();
            $table->decimal('horometro_registro', 10, 1);
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->index(['equipo_id', 'fecha_carga']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cargas_combustible');
    }
};
