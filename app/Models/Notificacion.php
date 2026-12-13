<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Webhook recibido de un proveedor de pago, con su evento normalizado.
 */
class Notificacion extends Model
{
    use LogsActivity;

    public const ESTADOS = ['Pendiente', 'Aprobado', 'Cancelado', 'Rechazado', 'Expirado', 'Reembolsado', 'Desconocido'];

    protected $table = 'notificaciones';

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('model event')
            ->logAll()
            ->logExcept(['contenido', 'evento'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function entregas()
    {
        return $this->hasMany(Entrega::class);
    }

    /**
     * Clave de atención según la peor entrega: 'fallas' si alguna falló, 'pendientes' si alguna sigue
     * pendiente, 'al-dia' si todas se entregaron y 'sin-destino' si no tiene entregas.
     */
    public function formatearAtencion(): string
    {
        $estados = [];

        foreach ($this->entregas as $entrega) {
            $estados[] = $entrega->estado;
        }

        return match (true) {
            in_array('Fallida', $estados) => 'fallas',
            in_array('Pendiente', $estados) => 'pendientes',
            $estados === [] => 'sin-destino',
            default => 'al-dia',
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contenido' => 'array',
            'evento' => 'array',
        ];
    }
}
