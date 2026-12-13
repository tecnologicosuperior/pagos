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

	<body>

		<main class="login-wrapper">
			<section class="login-content">
				<div class="login-userset">
					<div class="login-logo">
						<img src="{{ asset(config('app.logo')) }}" alt="{{ config('app.name') }}" class="logo-light">
						<img src="{{ asset(config('app.logo-inv')) }}" alt="{{ config('app.name') }}" class="logo-dark">
					</div>

					<div class="login-userheading">
						<h3>Iniciar sesión</h3>
						<h4>Ingrese al panel de {{ config('app.name') }} con su correo y contraseña.</h4>
					</div>

					<form action="{{ route('login') }}" method="POST" novalidate x-data="{ type: 'password' }">
						@csrf
						@error('status')
							<div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
								<iconify-icon icon="mdi:alert-octagon-outline" class="f-20"></iconify-icon>
								<span>{{ $message }}</span>
							</div>
						@enderror

						<x-form.input type="email" label="Correo electrónico" field="email" placeholder="ejemplo@mail.com"
							value="{{ old('email') }}" required autocomplete="email" @class(['border-end-0', 'is-invalid' => $errors->has('status')])>
							<span class="input-group-text border-start-0"><iconify-icon icon="mdi:email-outline"></iconify-icon></span>
						</x-form.input>

						<x-form.input type="password" label="Contraseña" field="password" placeholder="************"
							x-bind:type="type" required autocomplete="current-password" @class(['input-password', 'is-invalid' => $errors->has('status')])>
							<button class="toggle-password hint" type="button" @click="type = type === 'password' ? 'text' : 'password'" title="Mostrar contraseña" aria-label="Mostrar contraseña"></button>
						</x-form.input>

						<x-form.check field="remember" :error="false">Recuérdame</x-form.check>

						<button type="submit" class="btn btn-primary btn-login" @click="type = 'password'">Iniciar sesión</button>
					</form>

					<p class="login-copyright">Copyright © {{ date('Y') }} {{ config('institucion.nombre') }}</p>
				</div>
			</section>

			<aside class="login-img">
				<x-login-ilustracion />
			</aside>
		</main>

        @livewireScripts
	</body>
</html>
