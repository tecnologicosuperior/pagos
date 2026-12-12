<?php

use Livewire\Component;
use SweetAlert2\Laravel\Traits\WithSweetAlert;

new class extends Component
{
    use WithSweetAlert;

    function testSwal(): void
    {
        $this->swalSuccess([
            'title' => '¡Hola!',
            'text' => 'Este es un mensaje de prueba.'
        ]);
    }
};