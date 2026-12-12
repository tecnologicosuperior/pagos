<?php

use App\Models\Notificacion;
use Illuminate\Support\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Listado paginado de las notificaciones recibidas con el estado de sus entregas,
 * filtrable por estado, referencia o transacción y rango de fechas.
 */
new class extends Component
{
    use WithPagination;

    public string $buscar = '';

    public string $estado = '';

    public string $fechaDesde = '';

    public string $fechaHasta = '';

    /**
     * Regresa a la primera página cada vez que cambia un filtro.
     */
    public function updated(string $propiedad): void
    {
        if (in_array($propiedad, ['buscar', 'estado', 'fechaDesde', 'fechaHasta'])) {
            $this->resetPage();
        }
    }

    /**
     * Limpia todos los filtros del listado.
     */
    public function limpiarFiltros(): void
    {
        $this->reset('buscar', 'estado', 'fechaDesde', 'fechaHasta');
        $this->resetPage();
    }

    /**
     * Devuelve la fecha si tiene el formato Y-m-d; de lo contrario se ignora el filtro.
     */
    private function fechaValida(string $fecha): ?string
    {
        return $fecha !== '' && Carbon::canBeCreatedFromFormat($fecha, 'Y-m-d') ? $fecha : null;
    }

    public function render()
    {
        $desde = $this->fechaValida($this->fechaDesde);
        $hasta = $this->fechaValida($this->fechaHasta);

        $notificaciones = Notificacion::query()
            ->with('entregas')
            ->when(in_array($this->estado, Notificacion::ESTADOS), fn ($query) => $query->where('estado', $this->estado))
            ->when(trim($this->buscar) !== '', fn ($query) =>
                $query->whereAny(['referencia', 'transaccion_id'], 'like', '%' . trim($this->buscar) . '%')
            )
            ->when($desde !== null, fn ($query) => $query->whereDate('created_at', '>=', $desde))
            ->when($hasta !== null, fn ($query) => $query->whereDate('created_at', '<=', $hasta))
            ->latest('id')
            ->paginate(15);

        return $this->view([
            'notificaciones' => $notificaciones,
            'estados' => Notificacion::ESTADOS,
        ]);
    }
};
