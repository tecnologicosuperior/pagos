<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Envío del evento de una notificación a una plataforma destino.
 */
class Entrega extends Model
{
    use LogsActivity;

    public const ESTADOS = ['Pendiente', 'Entregada', 'Fallida'];

    protected $table = 'entregas';

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('model event')
            ->logAll()
            ->logExcept(['respuesta'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function notificacion()
    {
        return $this->belongsTo(Notificacion::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'intentos' => 'integer',
            'ronda' => 'integer',
            'codigo_respuesta' => 'integer',
            'ultimo_intento_en' => 'datetime',
            'entregada_en' => 'datetime',
        ];
    }
}
