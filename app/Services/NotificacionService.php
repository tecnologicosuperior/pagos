<?php

namespace App\Services;

use App\Jobs\EnviarEntrega;
use App\Models\Entrega;
use App\Models\Notificacion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Registro de notificaciones de proveedores y programación de sus entregas.
 */
class NotificacionService
{
    /**
     * Guarda la notificación normalizada y programa una entrega a cada destino.
     * Devuelve null si la notificación ya se había recibido.
     *
     * @param  array{transaccion_id: string, referencia: ?string, estado: string, clave: string, transaccion: array<string, mixed>, usuario: array<string, mixed>}  $normalizada
     * @param  array<string, mixed>  $payload
     */
    public static function registrar(string $proveedor, array $normalizada, array $payload): ?Notificacion
    {
        if (Notificacion::query()->where('clave', $normalizada['clave'])->exists()) {
            return null;
        }

        $uuid = (string) Str::uuid();
        $entregas = [];

        DB::beginTransaction();

        try {
            $notificacion = Notificacion::create([
                'uuid' => $uuid,
                'proveedor' => $proveedor,
                'transaccion_id' => $normalizada['transaccion_id'],
                'referencia' => $normalizada['referencia'],
                'estado' => $normalizada['estado'],
                'clave' => $normalizada['clave'],
                'contenido' => $payload,
                'evento' => [
                    'version' => 1,
                    'evento' => $uuid,
                    'institucion' => config('institucion.id'),
                    'proveedor' => $proveedor,
                    'transaccion' => $normalizada['transaccion'],
                    'usuario' => $normalizada['usuario'],
                    'datos_proveedor' => $payload,
                ],
            ]);

            foreach (self::destinos($normalizada['referencia']) as $destino) {
                $entregas[] = Entrega::create([
                    'notificacion_id' => $notificacion->id,
                    'destino' => $destino,
                    'estado' => 'Pendiente',
                ]);
            }

            DB::commit();
        } catch (UniqueConstraintViolationException) {
            // Otra petición simultánea registró la misma notificación.
            DB::rollBack();

            return null;
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        foreach ($entregas as $entrega) {
            EnviarEntrega::dispatch($entrega);
        }

        return $notificacion;
    }

    /**
     * Destinos configurados para el prefijo de la referencia (texto antes del primer guion).
     *
     * @return array<int, string>
     */
    public static function destinos(?string $referencia): array
    {
        if (blank($referencia)) {
            return [];
        }

        $prefijo = Str::before($referencia, '-');
        $destinos = [];

        foreach (config('pagos.destinos') as $nombre => $destino) {
            if (in_array($prefijo, $destino['prefijos'] ?? [], true)) {
                $destinos[] = $nombre;
            }
        }

        return $destinos;
    }
}
