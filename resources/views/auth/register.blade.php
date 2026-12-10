@extends('layouts.app')
@section('title', 'Registro ciudadano')
@section('content')
<section class="auth-register-page" aria-labelledby="register-title">
    <div class="auth-register-card">
        <a class="auth-register-brand auth-brand-home" href="{{ route('home') }}" aria-label="TuAlerta, volver al inicio">
            <span class="auth-register-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M20 4c-8 0-14 3.2-14 9a6 6 0 0 0 6 6c5.8 0 8-7 8-15Z"/><path stroke-linecap="round" d="M4 21c2-5 6-8 12-11"/></svg>
            </span>
            <div>
                <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-800">TuAlerta · URUBAMBA</p>
                <p class="mt-1 text-sm text-stone-600">Participación y cuidado ambiental</p>
            </div>
        </a>
        <a class="auth-home-link" href="{{ route('home') }}"><svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7M5 9v11h14V9m-9 11v-6h4v6"/></svg>Volver al inicio</a>
        <div class="mt-7">
            <p class="text-sm font-bold uppercase tracking-[.14em] text-emerald-800">Nueva cuenta ciudadana</p>
            <h1 id="register-title" class="mt-2 text-3xl font-bold tracking-tight">Únete a TuAlerta</h1>
            <p class="mt-2 text-sm text-stone-600">Crea tu cuenta para registrar reportes y consultar su seguimiento.</p>
        </div>
        <form class="auth-register-form mt-6 space-y-4" method="POST" action="{{ route('register.store') }}">@csrf
            <label class="block text-sm font-semibold text-stone-700">Nombre <span class="text-emerald-800" aria-hidden="true">*</span><input required maxlength="100" name="name" value="{{ old('name') }}" autocomplete="name" class="mt-2 min-h-12 w-full rounded-xl px-3.5"></label>
            <label class="block text-sm font-semibold text-stone-700">Correo electrónico <span class="text-emerald-800" aria-hidden="true">*</span><input required type="email" name="email" value="{{ old('email') }}" autocomplete="email" class="mt-2 min-h-12 w-full rounded-xl px-3.5"></label>
            <div>
                <label for="register-password" class="block text-sm font-semibold text-stone-700">Contraseña <span class="text-emerald-800" aria-hidden="true">*</span></label>
                <input id="register-password" required minlength="8" type="password" name="password" autocomplete="new-password" class="mt-2 min-h-12 w-full rounded-xl px-3.5">
                <span class="mt-1 block text-xs font-normal text-stone-500">Usa al menos 8 caracteres.</span>
                <label for="register-show-password" class="mt-2 inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm font-medium text-stone-600">
                    <input id="register-show-password" type="checkbox" aria-controls="register-password" class="h-5 w-5 rounded border-stone-300 text-emerald-700 focus-visible:outline-offset-2">
                    Mostrar contraseña
                </label>
            </div>
            <div>
                <label for="register-password-confirmation" class="block text-sm font-semibold text-stone-700">Confirmar contraseña <span class="text-emerald-800" aria-hidden="true">*</span></label>
                <input id="register-password-confirmation" required type="password" name="password_confirmation" autocomplete="new-password" class="mt-2 min-h-12 w-full rounded-xl px-3.5">
                <label for="register-show-password-confirmation" class="mt-2 inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm font-medium text-stone-600">
                    <input id="register-show-password-confirmation" type="checkbox" aria-controls="register-password-confirmation" class="h-5 w-5 rounded border-stone-300 text-emerald-700 focus-visible:outline-offset-2">
                    Mostrar confirmación de contraseña
                </label>
            </div>
            <button class="auth-register-submit min-h-12 w-full rounded-xl px-4 py-3 font-bold">Crear cuenta</button>
        </form>
        <p class="mt-5 text-center text-sm text-stone-600">¿Ya tienes cuenta? <a class="font-bold text-emerald-800 hover:underline" href="{{ route('login') }}">Inicia sesión</a></p>
    </div>
</section>
<script>
    document.getElementById('register-show-password')?.addEventListener('change', (event) => {
        document.getElementById('register-password').type = event.currentTarget.checked ? 'text' : 'password';
    });
    document.getElementById('register-show-password-confirmation')?.addEventListener('change', (event) => {
        document.getElementById('register-password-confirmation').type = event.currentTarget.checked ? 'text' : 'password';
    });
</script>
@endsection
