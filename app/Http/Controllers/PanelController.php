<?php

namespace App\Http\Controllers;

use App\Models\Notificacion;

/**
 * Panel de consulta de notificaciones de pago y sus entregas.
 */
class PanelController extends Controller
{
    public function notificaciones()
    {
        return view('admin.panel-notificaciones');
    }

    public function notificacion(Notificacion $notificacion)
    {
        return view('admin.panel-notificacion', compact('notificacion'));
    }
}
