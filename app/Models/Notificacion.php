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
