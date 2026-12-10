@extends('layouts.app')
@section('title', 'Crear contraseña nueva')
@section('content')
<section class="auth-register-page" aria-labelledby="reset-password-title">
    <div class="auth-register-card">
        <div class="auth-register-brand">
            <span class="auth-register-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5 6v5c0 4.5 2.8 8.1 7 10 4.2-1.9 7-5.5 7-10V6l-7-3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/></svg>
            </span>
            <div>
                <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-800">TuAlerta · Acceso seguro</p>
                <p class="mt-1 text-sm text-stone-600">Restablecimiento de contraseña</p>
            </div>
        </div>
        <div class="mt-7">
            <h1 id="reset-password-title" class="text-3xl font-bold tracking-tight">Crea una contraseña nueva</h1>
            <p class="mt-2 text-sm text-stone-600">El enlace es de un solo uso y tiene una vigencia limitada.</p>
        </div>
        @if($errorMessage)<p class="mt-4 rounded-xl border border-stone-300 bg-stone-50 p-3 text-sm" role="alert">{{ $errorMessage }}</p>@endif
        <p class="mt-4 text-sm text-stone-600" data-reset-link-status role="status" aria-live="polite">Validando el enlace privado…</p>
        <form class="auth-register-form mt-6 space-y-4" method="POST" action="{{ route('password.update') }}" data-reset-form hidden>@csrf
            <input type="hidden" name="token" value="{{ $token }}" data-reset-token>
            <input type="hidden" name="email" value="{{ $email }}" data-reset-email>
            <label class="block text-sm font-semibold text-stone-700">Nueva contraseña<input required minlength="8" type="password" name="password" autocomplete="new-password" class="mt-2 min-h-12 w-full rounded-xl px-3.5"></label>
            <label class="block text-sm font-semibold text-stone-700">Confirma la nueva contraseña<input required minlength="8" type="password" name="password_confirmation" autocomplete="new-password" class="mt-2 min-h-12 w-full rounded-xl px-3.5"></label>
            <button class="auth-register-submit min-h-12 w-full rounded-xl px-4 py-3 font-bold">Guardar contraseña nueva</button>
        </form>
        <p class="mt-5 text-center text-sm text-stone-600"><a class="font-bold text-emerald-800 hover:underline" href="{{ route('login') }}">Volver al inicio de sesión</a></p>
        <noscript><p class="mt-4 text-sm text-stone-600">Activa JavaScript para abrir el enlace privado de restablecimiento.</p></noscript>
    </div>
</section>
<script>
    (() => {
        const tokenInput = document.querySelector('[data-reset-token]');
        const emailInput = document.querySelector('[data-reset-email]');
        const resetForm = document.querySelector('[data-reset-form]');
        const status = document.querySelector('[data-reset-link-status]');
        const fragment = new URLSearchParams(window.location.hash.slice(1));
        const token = tokenInput?.value || fragment.get('token') || '';
        const email = emailInput?.value || fragment.get('email') || '';

        if (token && email && tokenInput && emailInput && resetForm) {
            tokenInput.value = token;
            emailInput.value = email;
            resetForm.hidden = false;
            if (status) status.textContent = 'Enlace listo para continuar. El secreto se retiró de la barra de direcciones.';
            if (window.location.hash) window.history.replaceState(null, document.title, window.location.pathname);
        } else if (status) {
            status.textContent = 'Este enlace no contiene la información necesaria. Solicita al administrador un enlace nuevo.';
        }
    })();
</script>
@endsection
