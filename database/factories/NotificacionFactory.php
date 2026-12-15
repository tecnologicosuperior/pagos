<?php

namespace Database\Factories;

use App\Models\Notificacion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Notificacion>
 */
class NotificacionFactory extends Factory
{
    protected $model = Notificacion::class;

    /**
     * Notificación aprobada de Paymentez con su evento normalizado.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $uuid = (string) Str::uuid();
        $transaccion = 'PR-' . fake()->unique()->numerify('######');

        return [
            'uuid' => $uuid,
            'proveedor' => 'paymentez',
            'transaccion_id' => $transaccion,
            'referencia' => '1-Inscripcion-' . fake()->numberBetween(1, 999),
            'estado' => 'Aprobado',
            'clave' => "paymentez|{$transaccion}|1|3",
            'contenido' => ['transaction' => ['id' => $transaccion, 'status' => '1', 'status_detail' => '3']],
            'evento' => ['version' => 1, 'evento' => $uuid, 'proveedor' => 'paymentez', 'transaccion' => ['id' => $transaccion, 'estado' => 'aprobado']],
        ];
    }
}
