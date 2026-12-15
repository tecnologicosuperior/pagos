<!DOCTYPE html>
<html lang="es">
	<head>

		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<meta name="format-detection" content="telephone=no">

		<title>{{ $title }} | {{ config('app.name') }}</title>

		<link rel="shortcut icon" type="image/x-icon" href="{{ asset(config('app.favicon')) }}"/>
		<x-theme-script/>
		<x-colors/>
		@vite(['resources/css/app.css', 'resources/js/app.js'])
		@livewireStyles
        @stack('styles')

	</head>
	<body>

		@include('sweetalert2::index')

    	<div id="main-wrapper">
			@auth
				<header class="topbar">
					<a href="{{ route('notificaciones.index') }}" class="topbar-logo" aria-label="Notificaciones">
						<img src="{{ asset(config('app.logo')) }}" alt="{{ config('app.name') }}" class="logo-light">
						<img src="{{ asset(config('app.logo-inv')) }}" alt="{{ config('app.name') }}" class="logo-dark">
					</a>
					<div class="topbar-actions">
						<span class="topbar-user d-none d-sm-inline">
							<iconify-icon icon="mdi:account-circle"></iconify-icon> {{ Auth::user()->nombre }}
						</span>
						<button type="button" class="btn btn-icon" data-theme-toggle aria-pressed="false" title="Cambiar tema" aria-label="Cambiar tema">
							<iconify-icon icon="mdi:theme-light-dark"></iconify-icon>
						</button>
						<form action="{{ route('logout') }}" method="POST" class="m-0">
							@csrf
							<button type="submit" class="btn btn-icon" title="Cerrar sesión" aria-label="Cerrar sesión">
								<iconify-icon icon="mdi:logout"></iconify-icon>
							</button>
						</form>
					</div>
				</header>
			@endauth
			<div class="content-body">
				<div class="container-fluid">
					{{ $slot }}
				</div>
			</div>
		</div>

		@livewireScripts
		@env ('production')
            <script>
                const isLikelyLivewireRejection = (reason) => {
                    if (!reason || reason.status !== null || reason.body !== null) {
                        return false;
                    }

                    const message = typeof reason.message === 'string' ? reason.message.toLowerCase() : '';
                    const stack = typeof reason.stack === 'string' ? reason.stack.toLowerCase() : '';
                    const fileName = typeof reason.fileName === 'string' ? reason.fileName.toLowerCase() : '';

                    return message.includes('livewire') || stack.includes('livewire') || fileName.includes('livewire');
                }

                window.addEventListener('unhandledrejection', function (event) {
                    if (isLikelyLivewireRejection(event.reason)) {
                        event.preventDefault();
                    }
                });
            </script>
        @endenv
		@stack('js')

    </body>
</html>