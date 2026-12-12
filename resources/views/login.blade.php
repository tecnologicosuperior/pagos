<!DOCTYPE html>
<html lang="en" class="h-100">
	<head>

		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
		<meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="format-detection" content="telephone=no">

		<title>Inicio de Sesión | {{ config('app.name') }}</title>

		<link rel="shortcut icon" type="image/x-icon" href="{{ asset(config('app.favicon')) }}"/>
		<x-theme-script/>
		<x-colors/>
		@vite(['resources/css/app.css', 'resources/css/stars.css', 'resources/js/app.js'])
        @livewireStyles

	</head>

	<body class="body-login h-100">

        <section class="banner-stars">
			<div class="star-bg">
				<div id='stars'></div>
				<div id='stars3'></div>
			</div>
		</section>

		<div class="container h-100 w-100">
			<div class="d-flex h-100 align-items-center justify-content-center">
                <div class="card">
                    <div class="card-body">
                        <div class="row p-4 pb-2">
                            <div class="col-12 align-content-center">
                                <div class="sign-in-form">
                                    <div class="mb-3">
                                        <h4 class="f-22 f-w-700 text-black">¡Bienvenid@ a {{ config('app.name') }}!</h4>
                                        <span class="fw-bold">Lorem ipsum dolor sit.</span>
                                    </div>
                                    <form action="{{ route('login') }}" method="POST" class="mt-3" novalidate x-data="{ type: 'password' }">
                                        @csrf
                                        @error('status')
                                            <div class="alert alert-danger alert-dismissible fade show">
                                                <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0"><polygon points="7.86 2 16.14 2 22 7.86 22 16.14 16.14 22 7.86 22 2 16.14 2 7.86 7.86 2"></polygon><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                                <span>{{ $message }}</span>
                                                {{-- <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="btn-close"></button> --}}
                                            </div>
                                        @enderror
                                        <div class="mb-3">
                                            <label for="email" class="mb-1" id="email-label"><strong>Correo*</strong></label>
                                            <div class="input-group has-validation">
                                                <div class="input-group-text px-2">
                                                    <iconify-icon icon="mdi:at"></iconify-icon>
                                                </div>
                                                <input type="email" name="email" id="email" @class(['form-control', 'is-invalid' => $errors->hasAny(['status', 'email'])]) value="{{ old('email') }}" placeholder="ejemplo@mail.com" aria-labelledby="email-label" required>
                                            </div>
                                            @error('email')
                                                <div class="m-l-5">
                                                    <small class="text-danger"> {{ $message }}</small>
                                                </div>
                                            @enderror
                                        </div>
                                        <div class="mb-3">
                                            <label for="password" class="mb-1" id="password-label"><strong>Contraseña*</strong></label>
                                            <div class="input-group has-validation">
                                                <div class="input-group-text px-2">
                                                    <iconify-icon icon="mdi:lock"></iconify-icon>
                                                </div>
                                                <button class="toggle-password hint" type="button" @click="type = type === 'password' ? 'text' : 'password'" title="Mostrar contraseña" aria-label="Mostrar contraseña"></button>
                                                <input :type="type" name="password" id="password" @class(['form-control', 'input-password', 'is-invalid' => $errors->hasAny(['status', 'password'])]) value="{{ old('password') }}" placeholder="************" aria-labelledby="password-label" required>
                                            </div>
                                            @error('password')
                                                <div class="m-l-5">
                                                    <small class="text-danger"> {{ $message }}</small>
                                                </div>
                                            @enderror
                                        </div>
                                        <div class="d-flex justify-content-between m-y-25">
                                            <div class="mb-3">
                                                <div class="form-check custom-checkbox ms-1 link">
                                                    <input type="checkbox" name="remember" class="form-check-input" id="remember" aria-labelledby="label-remember">
                                                    <label class="form-check-label" for="remember" id="label-remember">Recuérdame</label>
                                                </div>
                                            </div>
                                            {{-- <span class="mb-3 m-l-5">
                                                <a class="text-underline" href="{{ route('password-request') }}">¿Olvidaste tu contraseña?</a>
                                            </span> --}}
                                        </div>
                                        <div class="text-end">
                                            <button type="submit" class="btn btn-primary btn-block" @click="type = 'password'">Iniciar Sesión</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
			</div>
		</div>

        @livewireScripts
	</body>
</html>