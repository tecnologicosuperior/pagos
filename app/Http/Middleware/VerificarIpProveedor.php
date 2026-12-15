<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe los webhooks de un proveedor a sus IPs o rangos CIDR configurados.
 * Con la lista vacía no se aplica ningún filtro.
 */
class VerificarIpProveedor
{
    public function handle(Request $request, Closure $next, string $proveedor): Response
    {
        $ips = config("pagos.proveedores.{$proveedor}.ips", []);

        if ($ips === [] || IpUtils::checkIp((string) $request->ip(), $ips)) {
            return $next($request);
        }

        Log::warning('Webhook rechazado por IP no permitida', [
            'proveedor' => $proveedor,
            'ip' => $request->ip(),
        ]);

        return response()->json(['status' => 'error', 'message' => 'IP no permitida'], 403);
    }
}
