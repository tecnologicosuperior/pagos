{{--
    Las vistas de error propias de Laravel (401, 402, 403, 404, 419, 429, 500, 503) extienden errors::minimal
    y tienen prioridad sobre 4xx/5xx. Se redirigen al layout para que todos los errores usen el mismo diseño.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-100">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('code') · @yield('title') | {{ config('app.name') }}</title>

        <link rel="shortcut icon" type="image/x-icon" href="{{ asset(config('app.favicon')) }}"/>
        <x-theme-script/>
        <x-colors/>
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            body {
                background: var(--color-background);
                color: var(--color-font);
            }

            .error-card {
                max-width: 440px;
                background: var(--color-foreground);
            }

            .error-code {
                font-size: 3.5rem;
                line-height: 1;
                letter-spacing: -.03em;
                color: rgba(var(--color-primary));
                background: rgba(var(--color-primary), .12);
            }

            .error-code img {
                max-height: 48px;
                max-width: 180px;
            }

            .error-reference {
                user-select: all;
            }

            .text-balance {
                text-wrap: balance;
            }
        </style>
    </head>
    <body class="h-100">
        <main class="d-flex align-items-center justify-content-center min-vh-100 p-4">
            <div class="card error-card w-100 border-0 shadow-sm rounded-4 text-center p-4 p-sm-5">

                <h1 class="error-code d-inline-flex align-items-center justify-content-center gap-2 fw-bolder rounded-3 px-4 py-3 mx-auto mb-4">
                    <img src="{{ asset(config('app.favicon')) }}" alt="{{ config('app.name') }}" onerror="this.remove()">
                    @yield('code')
                </h1>

                <h2 class="fs-5 fw-semibold mb-2 text-balance">@yield('message')</h2>

                <p class="text-body-secondary small mb-4 text-balance">
                    @hasSection('hint')
                        @yield('hint')
                    @else
                        {{ __('Something went wrong, but don\'t worry. You can go back or return to the home page.') }}
                    @endif
                </p>

                @php
                    $reference = \Illuminate\Support\Facades\Context::get('reference');
                    $occurredAt = now()->format('Y-m-d H:i:s');
                @endphp

                <div class="bg-body-tertiary rounded-3 small p-3 mb-4">
                    @if ($reference)
                        <div>{{ __('Reference') }}: <span class="error-reference font-monospace fw-semibold">{{ $reference }}</span></div>
                    @endif
                    <div class="mb-2">{{ __('Date') }}: <span class="font-monospace">{{ $occurredAt }}</span></div>

                    <button type="button" id="copy-details" class="btn btn-sm btn-outline-gray"
                        data-details="{{ implode("\n", array_filter([
                            __('Error') . ': ' . trim($__env->yieldContent('code')) . ' - ' . trim($__env->yieldContent('message')),
                            $reference ? __('Reference') . ': ' . $reference : null,
                            __('Date') . ': ' . $occurredAt,
                            'URL: ' . request()->fullUrl(),
                        ])) }}"
                        data-copied="{{ __('Copied!') }}">
                        {{ __('Copy details') }}
                    </button>
                </div>

                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="javascript:history.back()" class="btn btn-outline-secondary fw-semibold px-4">{{ __('Go back') }}</a>
                    <a href="{{ url('/') }}" class="btn btn-primary fw-semibold px-4">{{ __('Home') }}</a>
                </div>

                <div class="mt-4 small text-body-secondary">
                    &copy; {{ date('Y') }} {{ config('app.name') }}
                </div>
            </div>
        </main>

        <script>
            document.getElementById('copy-details')?.addEventListener('click', async function () {
                const button = this;
                const text = button.dataset.details;

                try {
                    // El Clipboard API solo funciona en HTTPS o localhost
                    await navigator.clipboard.writeText(text);
                } catch {
                    const textarea = document.createElement('textarea');
                    textarea.value = text;
                    textarea.style.position = 'fixed';
                    textarea.style.opacity = '0';
                    document.body.appendChild(textarea);
                    textarea.select();
                    document.execCommand('copy');
                    textarea.remove();
                }

                const label = button.textContent;
                button.textContent = button.dataset.copied;
                setTimeout(() => button.textContent = label, 2000);
            });
        </script>
    </body>
</html>