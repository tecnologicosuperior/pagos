<?php

use App\Services\PaymentezService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Formulario público para generar en Paymentez un enlace de pago de concepto abierto. El enlace no se
 * guarda: se muestra para pagarlo o copiarlo, con un límite de enlaces por minuto para cada IP.
 */
new class extends Component
{
    private const MAXIMO_ENLACES_POR_MINUTO = 5;

    #[Validate('required|string|min:2|max:60')]
    public ?string $nombre = null;

    #[Validate('required|string|min:2|max:60')]
    public ?string $apellido = null;

    public ?string $tipoDocumento = null;

    #[Validate('required|alpha_num|min:5|max:20')]
    public ?string $documento = null;

    #[Validate('required|email|max:120')]
    public ?string $correo = null;

    #[Validate('required|string|min:3|max:100')]
    public ?string $concepto = null;

    #[Validate('required|integer|min:1000')]
    public int|string|null $valor = null;

    #[Validate('nullable|string|max:120')]
    public ?string $observacion = null;

    #[Locked]
    public ?string $enlacePago = null;

    /**
     * Regla del tipo de documento. La lista sale de config('pagos.tipos_documento') y un atributo
     * #[Validate] no puede leer la configuración; el resto de reglas siguen en los atributos.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'tipoDocumento' => ['required', Rule::in(config('pagos.tipos_documento'))],
        ];
    }

    /**
     * Valida en vivo cada campo al cambiar.
     */
    public function updated(string $propiedad): void
    {
        $this->validateOnly($propiedad);
    }

    /**
     * Genera el enlace de pago en Paymentez con los datos del formulario.
     */
    public function generarEnlacePago(): void
    {
        $this->validate();

        $llaveLimite = 'generar-enlace-pago:' . request()->ip();

        if (RateLimiter::tooManyAttempts($llaveLimite, self::MAXIMO_ENLACES_POR_MINUTO)) {
            throw ValidationException::withMessages([
                'enlacePago' => ['Has generado demasiados enlaces de pago. Intenta de nuevo en ' . RateLimiter::availableIn($llaveLimite) . ' segundos.'],
            ]);
        }

        RateLimiter::hit($llaveLimite, 60);

        try {
            $url = PaymentezService::generarEnlacePagoLibre(
                $this->documento,
                Str::upper(trim($this->nombre)),
                Str::upper(trim($this->apellido)),
                trim($this->correo),
                $this->descripcionPago(),
                (int) $this->valor
            );
        } catch (Exception $e) {
            Log::error('Error al generar el enlace de pago libre: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            $url = null;
        }

        if (!$url) {
            throw ValidationException::withMessages([
                'enlacePago' => ['No fue posible generar el enlace de pago. Intenta de nuevo en unos minutos.'],
            ]);
        }

        $this->enlacePago = $url;
    }

    /**
     * Limpia el formulario y el enlace generado para crear uno nuevo.
     */
    public function nuevoEnlace(): void
    {
        $this->reset(['nombre', 'apellido', 'tipoDocumento', 'documento', 'correo', 'concepto', 'valor', 'observacion', 'enlacePago']);
        $this->resetValidation();
    }

    /**
     * Descripción del pago: abreviatura del tipo de documento, documento, concepto y, si hay, la observación.
     */
    private function descripcionPago(): string
    {
        $abreviaturaDocumento = Str::replace('.', '', Str::afterLast($this->tipoDocumento, ' - '));

        $descripcion = $abreviaturaDocumento . ' ' . $this->documento . ' - ' . trim($this->concepto);

        if (filled($this->observacion)) {
            $descripcion .= ' / ' . trim($this->observacion);
        }

        return $descripcion;
    }

    public function render()
    {
        return $this->view([
            'tiposDocumento' => config('pagos.tipos_documento'),
        ])->title('Realizar un Pago');
    }
};
