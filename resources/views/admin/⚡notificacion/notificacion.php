<?php

use App\Jobs\EnviarEntrega;
use App\Models\Notificacion;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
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

            $this->swalToastSuccess(['title' => "Reenvío a {$entrega->destino} programado."]);
        } catch (AuthorizationException) {
            $this->dispatch('errorAuth');
        }
    }

    public function render()
    {
        $this->notificacion->load(['entregas' => fn ($query) => $query->orderBy('id')]);

        return $this->view([
            'contenido' => json_encode($this->notificacion->contenido, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'evento' => json_encode($this->notificacion->evento, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }
};
