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