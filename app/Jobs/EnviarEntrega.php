<?php

namespace App\Jobs;

use App\Models\Entrega;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Envía el evento firmado de una notificación a su destino y reprograma el envío si falla.
 */
class EnviarEntrega implements ShouldQueue
{
    use Queueable;

    /**
     * Ronda de la entrega al programar el envío. Un reenvío manual abre una ronda nueva, y los envíos de
     * rondas anteriores (reintentos ya programados) terminan sin contactar al destino.
     */
    public int $ronda;

    /**
     * Segundos máximos de ejecución; debe ser menor que el `retry_after` de la cola.
     */
    public int $timeout = 60;

    /**
     * Errores inesperados (no de HTTP) tolerados antes de marcar la entrega como fallida; los reprogramados
     * por bloqueo y por la espera entre reintentos no cuentan.
     */
    public int $maxExceptions = 3;

    /**
     * Segundos de espera tras un error inesperado, para no reintentar en ciclo inmediato.
     */
    public int $backoff = 60;

    public function __construct(public Entrega $entrega)
    {
        $this->ronda = (int) ($entrega->ronda ?? 0);
    }

    /**
     * Los reintentos los controla la columna `intentos`; la cola solo evita ciclos infinitos con un plazo
     * (la suma de las esperas más una hora) en lugar de un número de intentos, para que los reprogramados
     * por un envío simultáneo de la misma entrega no agoten la entrega antes de tiempo.
     */
    public function retryUntil(): \DateTimeInterface
    {
        $espera = config('pagos.entregas.espera');
        $total = 0;

        for ($reintento = 0; $reintento < config('pagos.entregas.intentos') - 1; $reintento++) {
            $total += $espera[min($reintento, count($espera) - 1)];
        }

        return now()->addSeconds($total + 3600);
    }

    /**
     * Evita que un reintento y un reenvío manual de la misma entrega se ejecuten a la vez; el que llega
     * mientras otro está en curso se reprograma en lugar de descartarse.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping((string) $this->entrega->id))->releaseAfter(30)->expireAfter($this->timeout + 30)];
    }

    /**
     * Marca la entrega como fallida si el job termina por un error inesperado, salvo que un reenvío
     * manual ya haya abierto otra ronda.
     */
    public function failed(?\Throwable $exception): void
    {
        $this->actualizarSiSigueVigente([
            'estado' => 'Fallida',
            'respuesta' => Str::limit((string) $exception?->getMessage(), 5000),
        ]);
    }

    /**
     * Actualiza la entrega solo si sigue en la ronda de este envío, bloqueando la fila para que un
     * reenvío manual simultáneo no se pierda. Devuelve si la entrega se actualizó.
     *
     * @param  array<string, mixed>  $cambios
     */
    private function actualizarSiSigueVigente(array $cambios): bool
    {
        return DB::transaction(function () use ($cambios) {
            $entrega = Entrega::query()->lockForUpdate()->find($this->entrega->id);

            if ($entrega === null || $entrega->ronda !== $this->ronda) {
                return false;
            }

            $entrega->update($cambios);

            return true;
        });
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $entrega = $this->entrega->fresh('notificacion');

        if ($entrega === null || $entrega->estado === 'Entregada' || $entrega->ronda !== $this->ronda) {
            return;
        }

        $destino = config("pagos.destinos.{$entrega->destino}");

        if (blank(trim((string) ($destino['url'] ?? ''))) || blank(trim((string) ($destino['secreto'] ?? '')))) {
            // Nunca se envía un evento sin firma o a una URL vacía.
            $entrega->update(['estado' => 'Fallida', 'respuesta' => 'Destino sin URL o secreto configurado']);

            return;
        }
        $cuerpo = json_encode($entrega->notificacion->evento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $timestamp = (string) now()->timestamp;
        $codigo = null;

        try {
            $respuesta = Http::timeout(config('pagos.entregas.timeout'))
                ->withHeaders([
                    'X-Pagos-Evento' => $entrega->notificacion->uuid,
                    'X-Pagos-Timestamp' => $timestamp,
                    'X-Pagos-Firma' => 'sha256=' . hash_hmac('sha256', "{$timestamp}.{$cuerpo}", (string) $destino['secreto']),
                ])
                ->withBody($cuerpo, 'application/json')
                ->post($destino['url']);

            $codigo = $respuesta->status();
            $texto = $respuesta->body();
            $exitoso = $respuesta->successful();
        } catch (\Throwable $e) {
            $texto = $e->getMessage();
            $exitoso = false;
        }

        $intentos = $entrega->intentos + 1;
        $agotada = !$exitoso && $intentos >= config('pagos.entregas.intentos');

        $vigente = $this->actualizarSiSigueVigente([
            'intentos' => $intentos,
            'codigo_respuesta' => $codigo,
            'respuesta' => Str::limit($texto, 5000),
            'ultimo_intento_en' => now(),
            'estado' => $exitoso ? 'Entregada' : ($agotada ? 'Fallida' : 'Pendiente'),
            'entregada_en' => $exitoso ? now() : null,
        ]);

        if ($vigente && !$exitoso && !$agotada) {
            $espera = config('pagos.entregas.espera');
            $this->release($espera[min($intentos - 1, count($espera) - 1)]);
        }
    }
}
