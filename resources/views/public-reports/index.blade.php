@extends('layouts.app')
@section('title', 'Reportes públicos')
@section('content')
<section class="mx-auto max-w-4xl">
    <a class="text-sm font-semibold text-emerald-800 hover:underline" href="{{ auth()->check() ? route('dashboard') : route('login') }}">← {{ auth()->check() ? 'Ir al panel' : 'Iniciar sesión' }}</a>
    <div class="mt-4 overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm">
        <div class="bg-emerald-50 p-6 sm:p-9"><p class="text-sm font-bold uppercase tracking-[.14em] text-emerald-800">Urubamba · Reportes seguros</p><h1 class="mt-2 text-3xl font-bold tracking-tight">Reportes ambientales</h1><p class="mt-2 max-w-2xl text-sm text-stone-600">Consulta información general de incidencias, respetando la privacidad de las personas.</p><a class="mt-4 inline-flex min-h-10 items-center rounded-xl bg-emerald-800 px-4 font-semibold text-white" href="{{ route('public.map') }}">Abrir mapa seguro →</a></div>
        <div class="border-t border-stone-200 px-6 py-4 text-xs text-stone-600">La vista omite identidad, texto libre, coordenadas, referencias de ubicación y fotografías.</div>
        @if($reports->isEmpty())<div class="p-10 text-center"><span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-xl text-emerald-800" aria-hidden="true">⌁</span><p class="mt-3 font-semibold">Aún no hay reportes para mostrar</p></div>
        @else<div class="divide-y divide-stone-100">@foreach($reports as $report)<article class="flex flex-col gap-3 px-6 py-5 transition-colors hover:bg-stone-50 sm:flex-row sm:items-center sm:justify-between sm:px-9"><div class="flex items-center gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800" aria-hidden="true">⌁</span><div><h2 class="font-bold">Reporte ambiental</h2><p class="mt-1 text-sm text-stone-600">{{ $report->category->name }} · Provincia de Urubamba</p></div></div><div class="flex items-center justify-between gap-4 sm:flex-col sm:items-end sm:gap-2"><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-900">{{ \App\Http\Controllers\ReportController::statusLabel($report->status) }}</span><p class="text-xs text-stone-500">{{ $report->created_at->format('d/m/Y') }}</p></div></article>@endforeach</div>@endif
    </div>
</section>
@endsection
