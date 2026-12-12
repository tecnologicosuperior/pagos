<?php

namespace App\Logging;

use Illuminate\Log\Logger;
use Monolog\Formatter\LineFormatter;

class CompactStackTrace
{
    /**
     * Reduce el stacktrace de los logs a los frames del código de la aplicación.
     * Omite frames de vendor, {main}, [internal function], public/index.php, artisan,
     * archivos fuera del proyecto y el paso entre middlewares ($next), y muestra las
     * rutas relativas a la raíz del proyecto.
     * Los números de frame (#N) se conservan, por lo que los saltos indican frames omitidos.
     */
    public function __invoke(Logger $logger): void
    {
        foreach ($logger->getHandlers() as $handler) {
            $formatter = $handler->getFormatter();

            if (! $formatter instanceof LineFormatter) {
                continue;
            }

            $formatter->setBasePath(base_path());

            $formatter->includeStacktraces(true, function (string $line): ?string {
                $isNoise = preg_match(
                    // Frames de vendor, punto de entrada, internos o fuera del proyecto (rutas absolutas, ej. Herd/Valet)
                    '/^#\d+ (vendor[\\\\\/]|public[\\\\\/]index\.php|artisan\(|\[internal function\]|\{main\}|[A-Za-z]:[\\\\\/]|\/)/',
                    $line,
                ) || preg_match(
                    // Paso de middlewares ($next($request)), no aporta información
                    '/\): Illuminate[\\\\\/]Pipeline[\\\\\/]Pipeline->\{closure/',
                    $line,
                );

                return $isNoise ? null : $line;
            });
        }
    }
}