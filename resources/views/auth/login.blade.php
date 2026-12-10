@extends('layouts.app')
@section('title', 'Iniciar sesión')
@section('content')
<section class="auth-login-page" aria-labelledby="login-title">
    <div class="auth-login-card">
        <a class="auth-login-brand auth-brand-home" href="{{ route('home') }}" aria-label="TuAlerta, volver al inicio">
            <span class="auth-login-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M20 4c-8 0-14 3.2-14 9a6 6 0 0 0 6 6c5.8 0 8-7 8-15Z"/><path stroke-linecap="round" d="M4 21c2-5 6-8 12-11"/></svg>
            </span>
            <div>
                <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-800">TuAlerta · URUBAMBA</p>
                <p class="mt-1 text-sm text-stone-600">Participación y cuidado ambiental</p>
            </div>
        </a>
        <a class="auth-home-link" href="{{ route('home') }}"><svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7M5 9v11h14V9m-9 11v-6h4v6"/></svg>Volver al inicio</a>

        <div class="mt-8">
            <p class="text-sm font-bold uppercase tracking-[.14em] text-emerald-800">Bienvenido de nuevo</p>
            <h1 id="login-title" class="mt-2 text-3xl font-bold tracking-tight">Cuidar del entorno empieza con escuchar.</h1>
            <p class="mt-2 text-sm text-stone-600">Ingresa a tu espacio de TuAlerta para registrar reportes y acompañar su atención.</p>
        </div>

        <form class="auth-login-form mt-7 space-y-5" method="POST" action="{{ route('login.store') }}">@csrf
            <label class="block text-sm font-semibold text-stone-700">Correo electrónico <span class="text-emerald-800" aria-hidden="true">*</span><input required type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="correo@ejemplo.com" class="mt-2 min-h-12 w-full rounded-xl px-3.5"></label>
            <div>
                <label for="login-password" class="block text-sm font-semibold text-stone-700">Contraseña <span class="text-emerald-800" aria-hidden="true">*</span></label>
                <input id="login-password" required type="password" name="password" autocomplete="current-password" placeholder="Ingresa tu contraseña" class="mt-2 min-h-12 w-full rounded-xl px-3.5">
                <label for="login-show-password" class="mt-3 inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm font-medium text-stone-600">
                    <input id="login-show-password" type="checkbox" aria-controls="login-password" class="h-5 w-5 rounded border-stone-300 text-emerald-700 focus-visible:outline-offset-2">
                    Mostrar contraseña
                </label>
            </div>
            <label class="flex min-h-11 items-center gap-2 text-sm text-stone-600"><input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-stone-300 text-emerald-700"> Recordarme en este dispositivo</label>
            <button class="auth-login-submit min-h-12 w-full rounded-xl px-4 py-3 font-bold">Entrar a mi cuenta</button>
        </form>

        <p class="mt-6 text-center text-sm text-stone-600">¿Primera vez? <a class="font-bold text-emerald-800 hover:underline" href="{{ route('register') }}">Crea una cuenta ciudadana</a></p>
        <details class="auth-login-demo mt-7 rounded-2xl p-4 text-sm">
            <summary class="cursor-pointer font-semibold text-stone-700">Cuentas ficticias de demostración</summary>
            <div class="mt-3 space-y-1 text-stone-600"><p>Ciudadano: <code>ciudadano@ecoalerta.test</code></p><p>Personal ambiental: <code>personal@ecoalerta.test</code></p><p>Administrador: <code>admin@ecoalerta.test</code></p><p class="pt-1">Contraseña: <code>DemoEco2026!</code></p></div>
        </details>
    </div>
</section>
<script>
    document.getElementById('login-show-password')?.addEventListener('change', (event) => {
        document.getElementById('login-password').type = event.currentTarget.checked ? 'text' : 'password';
    });
</script>
@endsection
