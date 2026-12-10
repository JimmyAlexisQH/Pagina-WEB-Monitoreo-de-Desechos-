@extends('layouts.app')
@section('title', 'Usuarios')
@section('content')
<div class="mb-5"><a class="text-sm font-semibold text-emerald-800 hover:underline" href="{{ route('dashboard') }}">← Volver al panel</a></div>
<section class="overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm">
    <div class="border-b border-stone-200 bg-stone-50 p-6 sm:p-8"><p class="text-sm font-bold uppercase tracking-[.14em] text-emerald-700">Administración</p><div class="mt-2 flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><h1 class="text-3xl font-bold tracking-tight">Usuarios y roles</h1><p class="mt-2 text-sm text-stone-600">Administra el acceso de las cuentas registradas.</p></div><a class="inline-flex min-h-10 items-center font-semibold text-emerald-800 hover:underline" href="{{ route('admin.activity') }}">Consultar actividad <span class="ml-2" aria-hidden="true">→</span></a></div></div>
    <div class="divide-y divide-stone-100">@foreach($users as $user)
        <article class="flex flex-col gap-4 p-5 transition-colors hover:bg-stone-50 sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <div class="flex min-w-0 items-center gap-3"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 font-bold text-emerald-800" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span><div class="min-w-0"><p class="truncate font-bold">{{ $user->name }} @if(auth()->id() === $user->id)<span class="text-xs font-normal text-stone-500">(tu cuenta)</span>@endif</p><p class="truncate text-sm text-stone-600">{{ $user->email }}</p></div></div>
            <div class="flex flex-wrap items-center gap-2">
                <form class="flex flex-wrap items-center gap-2" method="POST" action="{{ route('admin.users.role', $user) }}">@csrf @method('PATCH')<label class="sr-only" for="role-{{ $user->id }}">Rol de {{ $user->name }}</label><select id="role-{{ $user->id }}" name="role" class="min-h-10 rounded-xl border-stone-300 px-3 text-sm" @disabled(auth()->id() === $user->id)>@foreach(['citizen'=>'Ciudadano','environmental_staff'=>'Personal ambiental','admin'=>'Administrador'] as $key=>$label)<option value="{{ $key }}" @selected($user->role === $key)>{{ $label }}</option>@endforeach</select><button class="min-h-10 rounded-xl border border-stone-200 px-4 text-sm font-semibold text-stone-700 hover:bg-stone-50" @disabled(auth()->id() === $user->id)>Guardar rol</button></form>
                <form method="POST" action="{{ route('admin.users.password-reset-link', $user) }}" data-user-name="{{ $user->name }}" onsubmit="return confirm('¿Generar un enlace temporal de restablecimiento para ' + this.dataset.userName + '?');">@csrf<button class="min-h-10 rounded-xl border border-stone-200 px-4 text-sm font-semibold text-stone-700 hover:bg-stone-50">Restablecer contraseña</button></form>
            </div>
        </article>
    @endforeach</div>
</section>
@endsection
