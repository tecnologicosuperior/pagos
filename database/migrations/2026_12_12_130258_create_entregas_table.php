<?php

use App\Models\Notificacion;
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
        Schema::create('entregas', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Notificacion::class)->constrained('notificaciones');
            $table->string('destino');
            $table->enum('estado', ['Pendiente', 'Entregada', 'Fallida'])->default('Pendiente');
            $table->unsignedInteger('intentos')->default(0);
            $table->unsignedInteger('ronda')->default(0);
            $table->unsignedSmallInteger('codigo_respuesta')->nullable();
            $table->text('respuesta')->nullable();
            $table->timestamp('ultimo_intento_en')->nullable();
            $table->timestamp('entregada_en')->nullable();
            $table->timestamps();

            $table->index(['estado', 'destino']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entregas');
    }
};
