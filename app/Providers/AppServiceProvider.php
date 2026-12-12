<?php

namespace App\Providers;

use App\Support\Livewire\PreventStaleLazyLoad;
use Hashids\Hashids;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Pluralizer;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Livewire::componentHook(PreventStaleLazyLoad::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        // Esquema https forzado al exponer la app a entornos de pruebas
        if (Str::contains(request()->getHost(), 'sharedwithexpose.com') || Str::contains(request()->getHost(), 'ngrok-free.app')) {
            URL::forceScheme('https');
        }

        // Configuración de paginación para usar Bootstrap 5
        Paginator::useBootstrapFive();

        // Destinatario forzado para entorno de desarrollo
        if (!App::environment('production')) {
            Mail::alwaysTo(config('mail.to'));
        }

        // Configuración de pluralización inteligente de Laravel en español
        Pluralizer::useLanguage('spanish');

        // Directivas Blade para roles de usuario
        Blade::if('estudiante', fn () => Auth::user()?->isEstudiante());

        Blade::if('administrador', fn () => Auth::user()?->isAdministrador());

        Blade::if('colaborador', fn () => Auth::user()?->isColaborador() || Auth::user()?->isAdministrador());

        // Macros de la clase Str para formateo de datos
        Str::macro('currency', fn ($price) => '$' . number_format($price, 0));

        Str::macro('currencyExcel', fn ($price) => (int) number_format($price, 0, '.', ''));

        Str::macro('numeroALetras', function ($numero) {
            $unidad = ['', 'UNO', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE'];
            $decenas = ['', 'DIEZ', 'VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
            $especiales = [10 => 'DIEZ', 11 => 'ONCE', 12 => 'DOCE', 13 => 'TRECE', 14 => 'CATORCE', 15 => 'QUINCE',
                16 => 'DIECISÉIS', 17 => 'DIECISIETE', 18 => 'DIECIOCHO', 19 => 'DIECINUEVE'];
            $centenas = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];

            if (!is_numeric($numero)) {
                return 'Número no válido';
            }

            $numero = intval($numero);

            if ($numero == 0) {
                return 'CERO';
            }

            if ($numero == 100) {
                return 'CIEN';
            }

            $resultado = '';

            if ($numero >= 1000000) {
                $millones = floor($numero / 1000000);
                $resto = $numero % 1000000;

                if ($millones == 1) {
                    $resultado .= 'UN MILLÓN ';
                } else {
                    $resultado .= Str::numeroALetras($millones) . ' MILLONES ';
                }

                if ($resto == 0) {
                    return trim($resultado);
                }

                $numero = $resto;
            }

            if ($numero >= 1000) {
                $miles = floor($numero / 1000);
                $resto = $numero % 1000;

                if ($miles == 1) {
                    $resultado .= 'MIL ';
                } else {
                    $resultado .= Str::numeroALetras($miles) . ' MIL ';
                }

                if ($resto == 0) {
                    return trim($resultado);
                }

                $numero = $resto;
            }

            if ($numero >= 100) {
                $centena = floor($numero / 100);
                $resultado .= $centenas[$centena] . ' ';
                $numero %= 100;

                if ($numero == 0) {
                    return trim($resultado);
                }
            }

            if ($numero >= 10 && $numero < 20) {
                return trim($resultado . $especiales[$numero]);
            }

            if ($numero >= 20) {
                $decena = floor($numero / 10);
                $unidadActual = $numero % 10;

                if ($decena == 2 && $unidadActual > 0) {
                    $resultado .= 'VEINTI' . $unidad[$unidadActual];

                    return trim($resultado);
                }

                $resultado .= $decenas[$decena];

                if ($unidadActual > 0) {
                    $resultado .= ' Y ';
                }

                $numero = $unidadActual;
            }

            if ($numero > 0) {
                $resultado .= $unidad[$numero];
            }

            return trim($resultado);
        });

        Str::macro('celular', function ($numero) {
            // Elimina espacios y caracteres no numéricos
            $numero = preg_replace('/\D/', '', $numero);

            // Si tiene 12 dígitos y empieza por 57 (ejemplo: 573136560668)
            if (strlen($numero) === 12 && Str::startsWith($numero, '57')) {
                $pais = '+57';
                $parte1 = substr($numero, 2, 3);
                $parte2 = substr($numero, 5, 3);
                $parte3 = substr($numero, 8, 4);

                return "{$pais} {$parte1}-{$parte2}-{$parte3}";
            }

            // Si tiene 10 dígitos (ejemplo: 3136560668)
            if (strlen($numero) === 10) {
                $parte1 = substr($numero, 0, 3);
                $parte2 = substr($numero, 3, 3);
                $parte3 = substr($numero, 6, 4);

                return "{$parte1}-{$parte2}-{$parte3}";
            }

            // Si no cumple el formato, retorna el número original
            return $numero;
        });

        Str::macro('encodeHashID', function ($id) {
            $hashids = new Hashids(env('HASHIDS_SALT'), env('HASHIDS_LENGTH'));

            return $hashids->encode($id);
        });

        Str::macro('decodeHashID', function ($hash) {
            $hashids = new Hashids(env('HASHIDS_SALT'), env('HASHIDS_LENGTH'));

            return $hashids->decode($hash)[0] ?? null;
        });

        // Listeners para eventos de comandos Artisan
        Event::listen(function (CommandStarting $event) {
            if ($event->command && Str::startsWith($event->command, 'app:')) {
                Log::info('Comando iniciado: ' . $event->command);
            }
        });

        Event::listen(function (CommandFinished $event) {
            if (!$event->command || !Str::startsWith($event->command, 'app:')) {
                return;
            }

            if ($event->exitCode === 0) {
                Log::info('Comando finalizado: ' . $event->command);
            } else {
                Log::error('Comando fallido: ' . $event->command, [
                    'exit_code' => $event->exitCode,
                ]);
            }
        });

        // Filtros de consultas para el uso de Nightwatch (Requiere importar clases)
        /* Nightwatch::rejectQueries(fn (Query $query) => str_contains($query->sql, 'into "jobs"'));

        Nightwatch::rejectQueries(fn (Query $query) => str_contains($query->sql, 'from "cache"') || str_contains($query->sql, 'into "cache"')
            || str_contains($query->sql, 'from "activity_log"') || str_contains($query->sql, 'into "activity_log"')
            || str_contains($query->sql, 'from "email_logs"') || str_contains($query->sql, 'into "email_logs"')
            || str_contains($query->sql, 'from "sessions"') || str_contains($query->sql, 'into "sessions"')); */
    }
}