@extends('layouts.app')
@section('title', 'Enlace de restablecimiento')
@section('content')
<section class="mx-auto max-w-2xl rounded-3xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8">
    <a class="text-sm font-semibold text-emerald-800 hover:underline" href="{{ route('admin.users') }}">← Volver a usuarios</a>
    <p class="mt-6 text-sm font-bold uppercase tracking-[.14em] text-emerald-700">Administración · Restablecimiento asistido</p>
    <h1 class="mt-2 text-2xl font-bold tracking-tight">Enlace temporal generado</h1>
    <p class="mt-3 text-sm text-stone-700">Usuario: <strong>{{ $targetName }}</strong> · {{ $targetEmail }}</p>
    <div class="mt-5 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-stone-800">
        <p class="font-semibold">El correo no está configurado para entrega.</p>
        <p class="mt-1">Entrega este enlace únicamente al usuario verificado por un canal externo seguro. No lo compartas en chats o espacios públicos. Se muestra solo en esta respuesta y vence en {{ $expiresInMinutes }} minutos; después de usarlo no volverá a ser válido.</p>
    </div>
    <label for="password-reset-link" class="mt-5 block text-sm font-semibold text-stone-700">Enlace privado de restablecimiento</label>
    <input id="password-reset-link" data-password-reset-link readonly value="{{ $resetUrl }}" class="mt-2 min-h-12 w-full rounded-xl border-stone-300 px-3 text-sm" onclick="this.select()" aria-describedby="password-reset-copy-status">
    <div class="mt-3 flex flex-wrap items-center gap-3">
        <button type="button" class="min-h-11 rounded-xl bg-emerald-800 px-4 font-semibold text-white" data-copy-password-reset-link>Copiar enlace</button>
        <p id="password-reset-copy-status" class="text-sm text-stone-600" data-password-reset-copy-status role="status" aria-live="polite"></p>
    </div>
</section>
<script>
    document.querySelector('[data-copy-password-reset-link]')?.addEventListener('click', async () => {
        const input = document.querySelector('[data-password-reset-link]');
        const status = document.querySelector('[data-password-reset-copy-status]');
        if (!input || !status) return;
        input.select();
        try {
            await navigator.clipboard.writeText(input.value);
            status.textContent = 'Enlace copiado. Entrégalo por un canal verificado.';
        } catch {
            status.textContent = 'Selecciona y copia el enlace manualmente; no se pudo acceder al portapapeles.';
        }
    });
</script>
@endsection
