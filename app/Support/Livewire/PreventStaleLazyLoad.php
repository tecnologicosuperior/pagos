<?php

namespace App\Support\Livewire;

use Livewire\ComponentHook;

use function Livewire\on;

class PreventStaleLazyLoad extends ComponentHook
{
    /**
     * El placeholder de un componente `lazy` se pinta con
     * `x-intersect="$wire.__lazyLoad(...)"`. Cuando el componente ya cargó, el
     * morph borra el atributo pero Alpine no destruye el IntersectionObserver
     * (solo lo desconecta si el elemento sale del DOM). Al volver a entrar en
     * viewport (pestañas de Bootstrap, modales que se reabren, scroll) se
     * vuelve a disparar `__lazyLoad` sobre un componente ya hidratado.
     *
     * Con `.once` el observer se desconecta en el primer disparo.
     */
    public static function provide()
    {
        on('render.placeholder', function ($component, $placeholder, $params) {
            return function ($html) {
                return str_replace(
                    'x-intersect="$wire.__lazyLoad(',
                    'x-intersect.once="$wire.__lazyLoad(',
                    $html
                );
            };
        });
    }

    /**
     * Red de seguridad para las peticiones obsoletas que sigan llegando (por
     * ejemplo desde pestañas que ya tenían el HTML anterior cargado).
     *
     * SupportLazyLoading solo atiende `__lazyLoad` mientras el componente se
     * está resucitando; en cualquier otro caso la llamada llega hasta
     * HandleComponents y revienta con MethodNotFoundException. La ignoramos y
     * dejamos que el componente se renderice normalmente.
     */
    public function call(string $method, array $params, callable $returnEarly)
    {
        if ($method !== '__lazyLoad') {
            return;
        }

        if ($this->storeGet('isLazyLoadHydrating') === true) {
            return;
        }

        $returnEarly();
    }
}