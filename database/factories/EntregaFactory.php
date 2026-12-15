<?php

namespace Database\Factories;

use App\Models\Entrega;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Entrega>
 */
class EntregaFactory extends Factory
{
    protected $model = Entrega::class;

    /**
     * Entrega pendiente hacia Diplomados, sin intentos.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'notificacion_id' => NotificacionFactory::new(),
            'destino' => 'diplomados',
            'estado' => 'Pendiente',
            'intentos' => 0,
        ];
    }

    /**
     * Entrega que agotó sus intentos con un error del destino.
     */
    public function fallida(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => 'Fallida',
            'intentos' => 5,
            'codigo_respuesta' => 500,
            'respuesta' => 'Error interno',
            'ultimo_intento_en' => now(),
        ]);
    }
}
