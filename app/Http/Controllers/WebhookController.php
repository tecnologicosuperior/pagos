<?php

namespace App\Http\Controllers;

use App\Services\NotificacionService;
use App\Services\PaymentezService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Recepción de webhooks de los proveedores de pago.
 */
class WebhookController extends Controller
{
    public function paymentez(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!is_array($payload) || ($errores = PaymentezService::errores($payload)) !== []) {
            return response()->json(['status' => 'error', 'message' => 'Webhook malformado', 'errors' => $errores ?? []], 422);
        }

        if (!PaymentezService::firmaValida($payload)) {
            return response()->json(['status' => 'error', 'message' => 'Firma inválida'], 401);
        }

        $notificacion = NotificacionService::registrar('paymentez', PaymentezService::normalizar($payload), $payload);

        return response()->json(['status' => $notificacion === null ? 'duplicado' : 'ok']);
    }
}
