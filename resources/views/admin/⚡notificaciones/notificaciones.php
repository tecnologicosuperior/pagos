<?php

use App\Models\Notificacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Listado paginado de las notificaciones recibidas con el estado de sus entregas,
 * filtrable por estado, referencia o transacción, rango de fechas y atención de las entregas.
 */
new class extends Component
{
    use WithPagination;

    /**
     * Filtros de atención disponibles como chips: clave => etiqueta y color del indicador.
     *
     * @var array<string, array{etiqueta: string, color: string}>
     */
    private const FILTROS_ATENCION = [
        'fallas' => ['etiqueta' => 'Con fallas', 'color' => 'danger'],
        'pendientes' => ['etiqueta' => 'Pendientes', 'color' => 'warning'],
        'al-dia' => ['etiqueta' => 'Al día', 'color' => 'success'],
    ];

    /**
     * Presentación de la atención de cada fila según su peor entrega.
     *
     * @var array<string, array{etiqueta: string, icono: string, color: string}>
     */
    private const ATENCION_FILA = [
        'fallas' => ['etiqueta' => 'Con fallas', 'icono' => 'mdi:close-circle-outline', 'color' => 'danger'],
        'pendientes' => ['etiqueta' => 'Pendiente', 'icono' => 'mdi:clock-outline', 'color' => 'warning'],
        'al-dia' => ['etiqueta' => 'Al día', 'icono' => 'mdi:check-circle-outline', 'color' => 'success'],
        'sin-destino' => ['etiqueta' => 'Sin destino', 'icono' => 'mdi:minus-circle-outline', 'color' => 'muted'],
    ];

    /**
     * Icono de cada estado de entrega, para no depender solo del color de la insignia.
     *
     * @var array<string, string>
     */
    private const ICONOS_ENTREGA = [
        'Entregada' => 'mdi:check-circle-outline',
        'Pendiente' => 'mdi:clock-outline',
        'Fallida' => 'mdi:close-circle-outline',
    ];

    public string $buscar = '';

    public string $estado = '';

    public string $fechaDesde = '';

    public string $fechaHasta = '';

    public string $atencion = '';

    /**
     * Regresa a la primera página cada vez que cambia un filtro.
     */
    public function updated(string $propiedad): void
    {
        if (in_array($propiedad, ['buscar', 'estado', 'fechaDesde', 'fechaHasta', 'atencion'])) {
            $this->resetPage();
        }
    }

    /**
     * Limpia todos los filtros del listado.
     */
    public function limpiarFiltros(): void
    {
        $this->reset('buscar', 'estado', 'fechaDesde', 'fechaHasta', 'atencion');
        $this->resetPage();
    }

    /**
     * Devuelve la fecha si tiene el formato Y-m-d; de lo contrario se ignora el filtro.
     */
    private function fechaValida(string $fecha): ?string
    {
        return $fecha !== '' && Carbon::canBeCreatedFromFormat($fecha, 'Y-m-d') ? $fecha : null;
    }

    /**
     * Consulta de notificaciones con los filtros de estado, búsqueda y fechas, sin el de atención.
     *
     * @return Builder<Notificacion>
     */
    private function consultaFiltrada(): Builder
    {
        $desde = $this->fechaValida($this->fechaDesde);
        $hasta = $this->fechaValida($this->fechaHasta);

        return Notificacion::query()
            ->when(in_array($this->estado, Notificacion::ESTADOS), fn ($query) => $query->where('estado', $this->estado))
            ->when(trim($this->buscar) !== '', fn ($query) =>
                $query->whereAny(['referencia', 'transaccion_id'], 'like', '%' . trim($this->buscar) . '%')
            )
            ->when($desde !== null, fn ($query) => $query->whereDate('created_at', '>=', $desde))
            ->when($hasta !== null, fn ($query) => $query->whereDate('created_at', '<=', $hasta));
    }

    /**
     * Restringe la consulta a la atención indicada: con fallas (alguna entrega Fallida), pendientes
     * (ninguna Fallida y alguna Pendiente) o al día (con entregas, ninguna Fallida ni Pendiente). Una clave desconocida
     * deja la consulta sin cambios.
     *
     * @param  Builder<Notificacion>  $query
     * @return Builder<Notificacion>
     */
    private function filtrarPorAtencion(Builder $query, string $atencion): Builder
    {
        return match ($atencion) {
            'fallas' => $query->whereHas('entregas', fn ($query) => $query->where('estado', 'Fallida')),
            'pendientes' => $query->whereDoesntHave('entregas', fn ($query) => $query->where('estado', 'Fallida'))
                ->whereHas('entregas', fn ($query) => $query->where('estado', 'Pendiente')),
            'al-dia' => $query->has('entregas')
                ->whereDoesntHave('entregas', fn ($query) => $query->whereIn('estado', ['Fallida', 'Pendiente'])),
            default => $query,
        };
    }

    /**
     * Clave de atención de una notificación según su peor entrega.
     */
    private function atencionDe(Notificacion $notificacion): string
    {
        $estados = [];

        foreach ($notificacion->entregas as $entrega) {
            $estados[] = $entrega->estado;
        }

        if (in_array('Fallida', $estados)) {
            return 'fallas';
        }

        if (in_array('Pendiente', $estados)) {
            return 'pendientes';
        }

        return $estados === [] ? 'sin-destino' : 'al-dia';
    }

    public function render()
    {
        $notificaciones = $this->filtrarPorAtencion($this->consultaFiltrada(), $this->atencion)
            ->with('entregas')
            ->latest('id')
            ->paginate(15);

        $conteos = ['todas' => $this->consultaFiltrada()->count()];

        foreach (array_keys(self::FILTROS_ATENCION) as $clave) {
            $conteos[$clave] = $this->filtrarPorAtencion($this->consultaFiltrada(), $clave)->count();
        }

        $atenciones = [];

        foreach ($notificaciones as $notificacion) {
            $atenciones[$notificacion->id] = self::ATENCION_FILA[$this->atencionDe($notificacion)];
        }

        return $this->view([
            'notificaciones' => $notificaciones,
            'estados' => Notificacion::ESTADOS,
            'filtrosAtencion' => self::FILTROS_ATENCION,
            'atencionActiva' => array_key_exists($this->atencion, self::FILTROS_ATENCION) ? $this->atencion : '',
            'conteos' => $conteos,
            'atenciones' => $atenciones,
            'iconosEntrega' => self::ICONOS_ENTREGA,
        ]);
    }
};
