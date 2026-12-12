<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('proveedor');
            $table->string('transaccion_id');
            $table->string('referencia')->nullable();
            $table->enum('estado', ['Pendiente', 'Aprobado', 'Cancelado', 'Rechazado', 'Expirado', 'Reembolsado', 'Desconocido']);
            $table->string('clave')->unique();
            $table->json('contenido');
            $table->json('evento');
            $table->timestamps();

            $table->index(['proveedor', 'transaccion_id']);
            $table->index('referencia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};
