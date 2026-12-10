@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-800">Administración</p><h1 class="mt-1 text-3xl font-bold">Papelera de reportes</h1><p class="mt-2 text-sm text-stone-600">Los reportes y sus evidencias se conservan hasta una decisión autorizada posterior.</p></div>
        <a class="rounded-xl border border-stone-200 px-4 py-2 font-semibold" href="{{ route('dashboard') }}">Volver al panel</a>
    </header>
    <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
        @forelse($reports as $report)
            <article class="border-b border-stone-100 p-5 last:border-0">
                <div class="flex flex-col justify-between gap-4 md:flex-row">
                    <div class="min-w-0">
                        <h2 class="font-bold">#{{ $report->id }} · {{ $report->title }}</h2>
                        <p class="mt-1 text-sm text-stone-600">{{ \Illuminate\Support\Str::limit($report->description, 180) }}</p>
                        <dl class="mt-3 grid gap-x-6 gap-y-1 text-xs text-stone-600 sm:grid-cols-2">
                            <div><dt class="inline font-semibold">Ciudadano: </dt><dd class="inline">{{ $report->citizen?->name ?? 'No disponible' }}</dd></div>
                            <div><dt class="inline font-semibold">Creado: </dt><dd class="inline">{{ $report->created_at->format('d/m/Y H:i') }}</dd></div>
                            <div><dt class="inline font-semibold">Eliminado: </dt><dd class="inline">{{ $report->deleted_at->format('d/m/Y H:i') }}</dd></div>
                            <div><dt class="inline font-semibold">Responsable: </dt><dd class="inline">{{ $report->deleter?->name ?? 'No disponible' }}</dd></div>
                            <div class="sm:col-span-2"><dt class="inline font-semibold">Motivo: </dt><dd class="inline">{{ $report->deletion_reason ?: 'Eliminado por el ciudadano titular' }}</dd></div>
                        </dl>
                    </div>
                    <form method="POST" action="{{ route('admin.reports.restore', $report->id) }}" onsubmit="return confirm('¿Restaurar este reporte? Volverá a los listados habituales según su visibilidad.');">
                        @csrf
                        <button class="min-h-10 rounded-xl border border-stone-300 px-4 text-sm font-semibold">Restaurar</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="p-8 text-center text-stone-600">La papelera está vacía.</p>
        @endforelse
    </section>
    <div class="mt-5">{{ $reports->links() }}</div>
</div>
@endsection
