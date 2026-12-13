<?php

use App\Jobs\EnviarEntrega;
use App\Models\Notificacion;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use SweetAlert2\Laravel\Traits\WithSweetAlert;

/**
 * Detalle de una notificación con su contenido original, el evento normalizado
 * y sus entregas, con la opción de reenviar manualmente cada entrega.
 */
new class extends Component
{
    use WithSweetAlert;

    /**
     * Presentación de la atención de la notificación según su peor entrega.
     *
     * @var array<string, array{etiqueta: string, icono: string, color: string}>
     */
    private const ATENCIONES = [
        'fallas' => ['etiqueta' => 'Con fallas', 'icono' => 'mdi:close-circle-outline', 'color' => 'danger'],
        'pendientes' => ['etiqueta' => 'Pendiente', 'icono' => 'mdi:clock-outline', 'color' => 'warning'],
        'al-dia' => ['etiqueta' => 'Al día', 'icono' => 'mdi:check-circle-outline', 'color' => 'success'],
        'sin-destino' => ['etiqueta' => 'Sin destino', 'icono' => 'mdi:minus-circle-outline', 'color' => 'muted'],
    ];

    /**
     * Color e icono de cada estado de entrega, para no depender solo del color.
     *
     * @var array<string, array{color: string, icono: string}>
     */
    private const ESTADOS_ENTREGA = [
        'Entregada' => ['color' => 'success', 'icono' => 'mdi:check-circle-outline'],
        'Pendiente' => ['color' => 'warning', 'icono' => 'mdi:clock-outline'],
        'Fallida' => ['color' => 'danger', 'icono' => 'mdi:close-circle-outline'],
    ];

    /**
     * Icono de cada estado del pago.
     *
     * @var array<string, string>
     */
    private const ICONOS_ESTADO_PAGO = [
        'Pendiente' => 'mdi:clock-outline',
        'Aprobado' => 'mdi:check-circle-outline',
        'Cancelado' => 'mdi:minus-circle-outline',
        'Rechazado' => 'mdi:close-circle-outline',
        'Expirado' => 'mdi:clock-alert-outline',
        'Reembolsado' => 'mdi:cash-refund',
        'Desconocido' => 'mdi:information-outline',
    ];

    #[Locked]
    public Notificacion $notificacion;

    /**
     * Reinicia la entrega a Pendiente con cero intentos y vuelve a programar su envío.
     * Conserva el último código y respuesta como historial hasta el siguiente intento.
     */
    public function reenviar(int $entregaId): void
    {
        try {
            if (!Auth::user()?->isAdministrador()) {
                throw new AuthorizationException('Solo un administrador puede reenviar entregas.');
            }

            $entrega = $this->notificacion->entregas()->find($entregaId);

            if ($entrega === null) {
                $this->swalToastError(['title' => 'La entrega no pertenece a esta notificación.']);

                return;
            }

            $entrega->update([
                'estado' => 'Pendiente',
                'intentos' => 0,
                'entregada_en' => null,
            ]);

            EnviarEntrega::dispatch($entrega);

            $this->swalToastSuccess(['title' => 'Reenvío a ' . Str::ucfirst($entrega->destino) . ' programado.']);
        } catch (AuthorizationException) {
            $this->dispatch('errorAuth');
        }
    }

    /**
     * Texto que explica la atención: cuántas entregas fallaron o siguen pendientes y a qué destinos.
     */
    private function textoAtencion(string $atencion): string
    {
        $total = $this->notificacion->entregas->count();
        $estado = $atencion === 'fallas' ? 'Fallida' : 'Pendiente';
        $destinos = [];

        foreach ($this->notificacion->entregas as $entrega) {
            if ($entrega->estado === $estado) {
                $destinos[] = Str::ucfirst($entrega->destino);
            }
        }

        $afectadas = count($destinos);
        $entregas = "{$afectadas} de {$total} " . ($total === 1 ? 'entrega' : 'entregas');
        $lista = Arr::join($destinos, ', ', ' y ');

        return match ($atencion) {
            'fallas' => "{$entregas} " . ($afectadas === 1 ? 'falló' : 'fallaron') . ": {$lista}. Revise la respuesta y reenvíe.",
            'pendientes' => "{$entregas} " . ($afectadas === 1 ? 'sigue pendiente' : 'siguen pendientes') . ": {$lista}. El sistema reintenta automáticamente.",
            'al-dia' => "Todas las entregas confirmadas ({$total} de {$total}).",
            default => 'La referencia no tiene destino configurado; no hay entregas.',
        };
    }

    /**
     * Resumen de las entregas por estado, por ejemplo «2 destinos · 1 entregada · 1 fallida».
     */
    private function resumenEntregas(): string
    {
        $total = $this->notificacion->entregas->count();

        if ($total === 0) {
            return 'Sin destinos configurados';
        }

        $conteos = [];

        foreach ($this->notificacion->entregas as $entrega) {
            $conteos[$entrega->estado] = ($conteos[$entrega->estado] ?? 0) + 1;
        }

        $partes = [$total . ($total === 1 ? ' destino' : ' destinos')];

        foreach (array_keys(self::ESTADOS_ENTREGA) as $estado) {
            if (isset($conteos[$estado])) {
                $partes[] = $conteos[$estado] . ' ' . Str::lower($estado) . ($conteos[$estado] === 1 ? '' : 's');
            }
        }

        return Arr::join($partes, ' · ');
    }

    /**
     * Tamaño legible de un texto en kilobytes, por ejemplo «1,2 KB».
     */
    private function tamano(string $texto): string
    {
        return number_format(Str::length($texto, '8bit') / 1024, 1, ',', '.') . ' KB';
    }

    public function render()
    {
        $this->notificacion->load(['entregas' => fn ($query) => $query->orderBy('id')]);

        $claveAtencion = $this->notificacion->formatearAtencion();
        $contenido = (string) json_encode($this->notificacion->contenido, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $evento = (string) json_encode($this->notificacion->evento, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $this->view([
            'atencion' => [...self::ATENCIONES[$claveAtencion], 'texto' => $this->textoAtencion($claveAtencion)],
            'resumenEntregas' => $this->resumenEntregas(),
            'estadosEntrega' => self::ESTADOS_ENTREGA,
            'iconoEstadoPago' => self::ICONOS_ESTADO_PAGO[$this->notificacion->estado] ?? 'mdi:information-outline',
            'intentosMaximos' => (int) config('pagos.entregas.intentos'),
            'contenido' => $contenido,
            'evento' => $evento,
            'tamanoContenido' => $this->tamano($contenido),
            'tamanoEvento' => $this->tamano($evento),
        ]);
    }
};
