<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Validación y normalización de los webhooks de Paymentez.
 */
class PaymentezService
{
    /**
     * Equivalencia de `transaction.status` con el estado del router.
     */
    private const ESTADOS = [
        '0' => 'Pendiente',
        '1' => 'Aprobado',
        '2' => 'Cancelado',
        '4' => 'Rechazado',
        '5' => 'Expirado',
    ];

    /**
     * `transaction.status_detail` que indica una devolución sobre una transacción cancelada.
     */
    private const DETALLE_REEMBOLSO = '7';

    /**
     * Equivalencia de `transaction.payment_method_type` con el método de pago del evento.
     */
    private const METODOS_PAGO = [
        '0' => 'tarjeta_credito',
        '7' => 'tarjeta_credito',
        '6' => 'pse',
        '3' => 'daviplata',
    ];

    /**
     * Errores de estructura del webhook; arreglo vacío si es válido.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, array<int, string>>
     */
    public static function errores(array $payload): array
    {
        return Validator::make($payload, [
            'transaction' => ['required', 'array'],
            'transaction.id' => ['required', 'string'],
            'transaction.status' => ['required', 'numeric'],
            'transaction.status_detail' => ['nullable', 'numeric'],
            'transaction.payment_method_type' => ['nullable', 'numeric'],
            'transaction.stoken' => ['required', 'string'],
            'transaction.dev_reference' => ['nullable', 'string'],
            'user' => ['required', 'array'],
            'user.id' => ['required', fn (string $atributo, mixed $valor, \Closure $fallar) => is_scalar($valor) || $fallar("El campo {$atributo} debe ser texto o número.")],
        ])->errors()->toArray();
    }

    /**
     * Comprueba el `stoken` con las credenciales SERVER y CLIENT de la instalación.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function firmaValida(array $payload): bool
    {
        $credenciales = config('pagos.proveedores.paymentez');
        $stoken = (string) $payload['transaction']['stoken'];

        foreach ([['server_code', 'server_key'], ['client_code', 'client_key']] as [$codigo, $llave]) {
            if (blank(trim((string) ($credenciales[$codigo] ?? ''))) || blank(trim((string) ($credenciales[$llave] ?? '')))) {
                continue;
            }

            $esperado = md5("{$payload['transaction']['id']}_{$credenciales[$codigo]}_{$payload['user']['id']}_{$credenciales[$llave]}");

            if (hash_equals($esperado, $stoken)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Datos normalizados de la transacción para registrar la notificación.
     *
     * @param  array<string, mixed>  $payload
     * @return array{transaccion_id: string, referencia: ?string, estado: string, clave: string, transaccion: array<string, mixed>, usuario: array<string, mixed>}
     */
    public static function normalizar(array $payload): array
    {
        $transaccion = $payload['transaction'];
        $status = (string) $transaccion['status'];
        $detalle = isset($transaccion['status_detail']) ? (string) $transaccion['status_detail'] : null;

        $estado = self::ESTADOS[$status] ?? 'Desconocido';

        if ($estado === 'Cancelado' && $detalle === self::DETALLE_REEMBOLSO) {
            $estado = 'Reembolsado';
        }

        return [
            'transaccion_id' => (string) $transaccion['id'],
            'referencia' => $transaccion['dev_reference'] ?? null,
            'estado' => $estado,
            'clave' => implode('|', ['paymentez', $transaccion['id'], $status, $detalle ?? '']),
            'transaccion' => [
                'id' => (string) $transaccion['id'],
                'referencia' => $transaccion['dev_reference'] ?? null,
                'estado' => Str::lower($estado),
                'estado_proveedor' => $status,
                'detalle_estado_proveedor' => $detalle,
                'monto' => isset($transaccion['amount']) ? (string) $transaccion['amount'] : null,
                'metodo_pago' => self::METODOS_PAGO[(string) ($transaccion['payment_method_type'] ?? '')] ?? 'otro',
                'codigo_autorizacion' => $transaccion['authorization_code'] ?? null,
            ],
            'usuario' => [
                'id' => (string) $payload['user']['id'],
                'email' => $payload['user']['email'] ?? null,
            ],
        ];
    }
}
