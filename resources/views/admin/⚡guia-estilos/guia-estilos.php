<?php

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Guía de estilos: muestra los colores, utilidades y componentes de resources/css/app.css
 * para probarlos visualmente, incluido el buscador con una tabla paginada de usuarios.
 */
new class extends Component
{
    use WithPagination;

    public string $buscar = '';

    /**
     * Regresa a la primera página cada vez que cambia la búsqueda.
     */
    public function updatedBuscar(): void
    {
        $this->resetPage();
    }

    /**
     * Simula una acción lenta para ver el spinner de carga de <x-button>.
     */
    public function simularCarga(): void
    {
        usleep(2000000);
    }

    public function render()
    {
        $usuarios = User::query()
            ->with('role')
            ->when($this->buscar !== '', fn ($query) =>
                $query->whereAny(['nombre', 'email', 'documento'], 'like', "%{$this->buscar}%")
            )
            ->orderBy('nombre')
            ->paginate(5);

        return $this->view([
            'usuarios' => $usuarios,
            'colores' => ['primary', 'secondary', 'tertiary', 'info', 'success', 'alert', 'warning', 'danger', 'gray', 'light-gray'],
        ]);
    }
};