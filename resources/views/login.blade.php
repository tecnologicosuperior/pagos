<!DOCTYPE html>
<html lang="es">
	<head>

		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
		<meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="format-detection" content="telephone=no">

		<title>Inicio de Sesión | {{ config('app.name') }}</title>

		<link rel="shortcut icon" type="image/x-icon" href="{{ asset(config('app.favicon')) }}"/>
		<x-theme-script/>
		<x-colors/>
		@vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles

	</head>

	<body class="login-page">

		<main class="login-wrapper">
			<div class="login-content">
				<div class="login-logo">
					<img src="{{ asset(config('app.logo')) }}" alt="{{ config('app.name') }}" class="logo-light">
					<img src="{{ asset(config('app.logo-inv')) }}" alt="{{ config('app.name') }}" class="logo-dark">
				</div>

				<div class="login-userheading">
					<h3>Iniciar sesión</h3>
					<h4>Ingrese con su correo y contraseña para acceder a {{ config('app.name') }}.</h4>
				</div>

				<form action="{{ route('login') }}" method="POST" novalidate x-data="{ type: 'password' }">
					@csrf
					@error('status')
						<div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
							<iconify-icon icon="mdi:alert-octagon-outline" class="f-20"></iconify-icon>
							<span>{{ $message }}</span>
						</div>
					@enderror

					<x-form.input type="email" label="Correo*" field="email" icon="mdi:at" placeholder="ejemplo@mail.com"
						value="{{ old('email') }}" required autocomplete="email" @class(['is-invalid' => $errors->has('status')]) />

					<x-form.input type="password" label="Contraseña*" field="password" icon="mdi:lock" placeholder="************"
						x-bind:type="type" required autocomplete="current-password" @class(['input-password', 'is-invalid' => $errors->has('status')])>
						<button class="toggle-password hint" type="button" @click="type = type === 'password' ? 'text' : 'password'" title="Mostrar contraseña" aria-label="Mostrar contraseña"></button>
					</x-form.input>

					<x-form.check field="remember" :error="false">Recuérdame</x-form.check>

					<button type="submit" class="btn btn-primary w-100 m-t-10" @click="type = 'password'">Iniciar sesión</button>
				</form>
			</div>
			<p class="login-copyright">© {{ date('Y') }} {{ config('institucion.nombre') }}</p>
		</main>

        @livewireScripts
	</body>
</html>
