@extends('layouts.app')
@section('title', 'Panel')
@section('content')
<div class="mb-7"><x-environmental-carousel /></div>
@if(auth()->user()->hasRole('citizen'))
    <div class="mb-7"><x-environmental-banner audience="Ciudadanía" :cta-url="route('reports.create')" /></div>
    <div class="mb-3"><h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Hola, {{ auth()->user()->name }}</h1><p class="mt-1 text-sm text-stone-600">Tu participación ayuda a cuidar el entorno de la comunidad.</p></div>

    <section aria-label="Estadísticas de mis reportes" class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard-stat label="Reportes realizados" :value="$stats['total']" icon="◉" />
        <x-dashboard-stat label="Pendientes" :value="$stats['pending']" icon="…" />
        <x-dashboard-stat label="En atención" :value="$stats['in_progress']" icon="⌁" />
        <x-dashboard-stat label="Resueltos" :value="$stats['resolved']" icon="✓" />
    </section>

    <section class="mt-5 grid gap-4 lg:grid-cols-[1fr_1.3fr]">
        <x-daily-tip :tip="$adviceOfDay" audience="Ciudadanía" />
        <nav class="dashboard-panel" aria-label="Accesos rápidos ciudadanos"><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-800">Accesos rápidos</p><h2 class="mt-1 text-lg font-bold">¿Qué necesitas hacer?</h2><div class="mt-4 grid gap-2 sm:grid-cols-2">
            <a class="quick-link quick-link--primary" href="{{ route('reports.create') }}"><span aria-hidden="true">＋</span><span><strong>Crear reporte</strong><small>Cuéntanos qué sucede</small></span><span class="ml-auto" aria-hidden="true">→</span></a>
            <a class="quick-link" href="#mis-reportes"><span aria-hidden="true">▤</span><span><strong>Consultar mis reportes</strong><small>Revisa el seguimiento</small></span><span class="ml-auto" aria-hidden="true">→</span></a>
            <a class="quick-link" href="#categorias"><span aria-hidden="true">⌕</span><span><strong>Ver categorías</strong><small>Explora los temas disponibles</small></span><span class="ml-auto" aria-hidden="true">→</span></a>
            <a class="quick-link" href="#recomendaciones"><span aria-hidden="true">✳</span><span><strong>Recomendaciones</strong><small>Ideas para cuidar el entorno</small></span><span class="ml-auto" aria-hidden="true">→</span></a>
            <a class="quick-link" href="{{ route('public.map') }}"><span aria-hidden="true">⌖</span><span><strong>Mapa ambiental</strong><small>Consulta puntos generalizados</small></span><span class="ml-auto" aria-hidden="true">→</span></a>
        </div></nav>
    </section>

    <div class="mt-5 grid gap-4 lg:grid-cols-[1.4fr_.8fr]">
        <section id="mis-reportes" class="dashboard-panel" aria-labelledby="citizen-reports-title">
            <div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-800">Seguimiento</p><h2 id="citizen-reports-title" class="mt-1 text-xl font-bold">Mis reportes recientes</h2><p class="mt-1 text-sm text-stone-600">Tus reportes se mantienen en un espacio privado.</p></div><span class="text-sm font-semibold text-stone-600">{{ $reports->count() }} total</span></div>
            @if($reports->isEmpty())
                <div class="empty-state mt-4"><span aria-hidden="true">▤</span><h3 class="mt-2 font-semibold">Todavía no tienes reportes</h3><p class="mt-1 text-sm text-stone-600">Cuando registres uno, podrás consultar aquí sus avances.</p><a class="mt-3 inline-flex font-bold text-emerald-800 hover:underline" href="{{ route('reports.create') }}">Crear mi primer reporte →</a></div>
            @else
                <div class="mt-4 space-y-3">@foreach($reports->take(4) as $report)<x-report-summary-card :report="$report" audience="citizen" />@include('reports._citizen-actions', ['report' => $report])@endforeach</div>
                @if($reports->count() > 4)<details class="mt-3"><summary class="cursor-pointer rounded-xl border border-stone-200 px-4 py-3 text-sm font-semibold">Ver {{ $reports->count() - 4 }} reportes anteriores</summary><div class="mt-3 space-y-3">@foreach($reports->slice(4) as $report)<x-report-summary-card :report="$report" audience="citizen" />@include('reports._citizen-actions', ['report' => $report])@endforeach</div></details>@endif
            @endif
        </section>

        <div class="space-y-4">
            <section id="categorias" class="dashboard-panel" aria-labelledby="categories-title"><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-800">Catálogo disponible</p><h2 id="categories-title" class="mt-1 text-lg font-bold">Categorías ambientales</h2>
                @if($categories->isEmpty())<p class="mt-3 text-sm text-stone-600">No hay categorías disponibles por ahora.</p>@else<div class="mt-3 flex flex-wrap gap-2">@foreach($categories as $category)<span class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium">{{ $category->name }}</span>@endforeach</div>@endif
            </section>
            <section id="recomendaciones" class="dashboard-panel" aria-labelledby="challenges-title"><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-800">Pequeñas acciones</p><h2 id="challenges-title" class="mt-1 text-lg font-bold">Retos para la comunidad</h2><ul class="mt-3 space-y-2 text-sm text-stone-700"><li class="flex gap-2"><span class="text-emerald-800" aria-hidden="true">○</span>Prueba reducir los plásticos de un solo uso esta semana.</li><li class="flex gap-2"><span class="text-emerald-800" aria-hidden="true">○</span>Separa tus residuos en casa y averigua cómo disponerlos.</li><li class="flex gap-2"><span class="text-emerald-800" aria-hidden="true">○</span>Revisa un hábito cotidiano para ahorrar agua.</li><li class="flex gap-2"><span class="text-emerald-800" aria-hidden="true">○</span>Participa en una jornada comunitaria si está disponible en tu zona.</li></ul><p class="mt-3 text-xs text-stone-500">Ideas voluntarias; no son actividades oficiales ni generan puntajes.</p></section>
        </div>
    </div>

@elseif(auth()->user()->hasRole('environmental_staff'))
    <div class="mb-7"><x-environmental-banner audience="Personal ambiental" /></div>
    <div class="mb-5"><p class="text-sm font-bold uppercase tracking-[.14em] text-emerald-800">Atención ambiental</p><h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Hola, {{ auth()->user()->name }}</h1><p class="mt-2 max-w-2xl text-stone-600">Tu trabajo contribuye a mantener una comunidad más limpia y saludable.</p></div>

    <section aria-label="Indicadores de trabajo" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard-stat label="Reportes asignados" :value="$stats['total']" icon="▤" />
        <x-dashboard-stat label="Pendientes de atención" :value="$stats['pending']" icon="…" />
        <x-dashboard-stat label="En atención" :value="$stats['in_progress']" icon="⌁" />
        <x-dashboard-stat label="Resueltos" :value="$stats['resolved']" icon="✓" />
    </section>

    <div class="mt-5 grid gap-4 lg:grid-cols-[1.4fr_.8fr]">
        <section id="prioridades" class="dashboard-panel" aria-labelledby="staff-reports-title"><div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-800">Bandeja asignada</p><h2 id="staff-reports-title" class="mt-1 text-xl font-bold">Prioridades de atención</h2><p class="mt-1 text-sm text-stone-600">Solo incluye reportes asignados a tu cuenta; ubicación aproximada.</p></div><span class="text-sm font-semibold text-stone-600">{{ $stats['total'] }} asignados</span></div>
            @if($reports->isEmpty())<div class="empty-state mt-4"><span aria-hidden="true">⌁</span><h3 class="mt-2 font-semibold">No tienes reportes asignados</h3><p class="mt-1 text-sm text-stone-600">Cuando se te asigne un reporte aparecerá aquí.</p></div>
            @else
                @php($activeReports = $reports->whereIn('status', ['received', 'assigned', 'in_progress']))
                @if($activeReports->isEmpty())<div class="empty-state mt-4"><span aria-hidden="true">✓</span><h3 class="mt-2 font-semibold">No hay atenciones pendientes</h3><p class="mt-1 text-sm text-stone-600">Tus reportes asignados están resueltos o cerrados.</p></div>@else<div id="pendientes" class="mt-4 space-y-3">@foreach($activeReports->take(5) as $report)<x-report-summary-card :report="$report" audience="staff" />@endforeach</div>@endif
                @if($reports->count() > 5)<details class="mt-3"><summary class="cursor-pointer rounded-xl border border-stone-200 px-4 py-3 text-sm font-semibold">Ver historial de mis reportes asignados</summary><div class="mt-3 space-y-3">@foreach($reports->slice(5) as $report)<x-report-summary-card :report="$report" audience="staff" />@endforeach</div></details>@endif
            @endif
        </section>

        <div class="space-y-4"><x-recent-activity :activities="$recentActivity" />
            <section class="dashboard-panel"><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-800">Buenas prácticas</p><h2 class="mt-1 text-lg font-bold">Atención responsable</h2><ul class="mt-3 space-y-2 text-sm leading-relaxed text-stone-700"><li>Registra intervenciones con fecha y observaciones objetivas.</li><li>Documenta con imágenes solo cuando sea necesario y evita captar personas o datos identificables.</li><li>Evalúa la seguridad antes y durante una inspección.</li><li>Protege la información ciudadana y comparte lo mínimo necesario.</li></ul></section>
        </div>
    </div>
    <nav class="mt-4 flex flex-wrap gap-2" aria-label="Accesos rápidos del personal"><a class="quick-link" href="#prioridades">Ver mis reportes asignados →</a><a class="quick-link" href="#prioridades">Consultar prioridades →</a><a class="quick-link" href="#recent-activity-title">Ver historial de intervenciones →</a><a class="quick-link" href="{{ route('reports.map') }}">Abrir mi mapa de asignaciones →</a></nav>

@else
    <div class="mb-8 flex flex-col justify-between gap-5 sm:flex-row sm:items-end"><div><p class="text-sm font-bold uppercase tracking-[.16em] text-emerald-700">TuAlerta · Administración</p><h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Hola, {{ auth()->user()->name }}</h1><p class="mt-2 max-w-2xl text-stone-600">Supervisa reportes, asignaciones y actividad del sistema.</p></div><a class="inline-flex min-h-11 items-center rounded-xl bg-emerald-800 px-4 font-semibold text-white" href="{{ route('admin.reports.map') }}">Mapa general →</a></div>
    <section aria-label="Resumen de reportes" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">@foreach([['Todos', $stats['total']], ['Recibidos', $stats['received']], ['En atención', $stats['in_progress']], ['Resueltos', $stats['resolved']]] as [$label, $value])<x-dashboard-stat :label="$label" :value="$value" icon="◉" />@endforeach</section>
    <section class="mt-8 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm"><div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-200 px-5 py-5 sm:px-6"><div><h2 class="text-lg font-bold">Reportes</h2><p class="mt-1 text-sm text-stone-600">Vista administrativa</p></div><div class="flex flex-wrap gap-4 text-sm"><a class="font-semibold text-emerald-800 hover:underline" href="{{ route('admin.users') }}">Usuarios y roles</a><a class="font-semibold text-emerald-800 hover:underline" href="{{ route('admin.activity') }}">Actividad</a><a class="font-semibold text-emerald-800 hover:underline" href="{{ route('admin.trash') }}">Papelera</a></div></div>
        @if($reports->isEmpty())<div class="empty-state m-5"><span aria-hidden="true">▤</span><h3 class="mt-2 font-semibold">No hay reportes</h3></div>@else<div class="divide-y divide-stone-100">@foreach($reports as $report)<div class="flex flex-col gap-4 px-5 py-5 sm:flex-row sm:items-center sm:justify-between"><div class="flex min-w-0 items-start gap-4"><div class="w-24 shrink-0 sm:w-28">@include('reports._photo-gallery', ['photos' => $report->photos, 'report' => $report])</div><div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><h3 class="font-semibold">{{ $report->title }}</h3><span class="rounded-full border border-stone-300 px-2.5 py-1 text-xs font-bold">{{ \App\Http\Controllers\ReportController::statusLabel($report->status) }}</span>@if($report->is_hidden)<span class="rounded-full border border-stone-300 px-2.5 py-1 text-xs">Oculto · {{ $report->hidden_reason }}</span>@endif</div><p class="mt-1 text-sm text-stone-600">{{ $report->category->name }} · {{ $report->location_label ?: 'Ubicación no indicada' }}</p><p class="mt-1 text-xs text-stone-500">Ciudadano: {{ $report->citizen->name }} · Asignado: {{ $report->assignee?->name ?? 'Sin asignar' }}</p></div></div><div class="flex flex-wrap gap-2"><a class="inline-flex min-h-10 items-center rounded-xl border border-stone-200 px-3 text-sm font-semibold" href="{{ route('reports.show', $report) }}">Ver seguimiento →</a><form method="POST" action="{{ route('reports.visibility', $report) }}" onsubmit="const reason = prompt('{{ $report->is_hidden ? 'Motivo de restauración:' : 'Motivo para ocultar la publicación:' }}'); if (!reason) return false; this.reason.value = reason; return confirm('{{ $report->is_hidden ? '¿Restaurar esta publicación?' : '¿Ocultar esta publicación?' }}');">@csrf @method('PATCH')<input type="hidden" name="reason"><button class="min-h-10 rounded-xl border border-stone-200 px-3 text-sm font-semibold">{{ $report->is_hidden ? 'Mostrar' : 'Ocultar' }}</button></form><form method="POST" action="{{ route('admin.reports.destroy', $report) }}" onsubmit="const reason = prompt('Indica el motivo para enviar a la papelera:'); if (!reason) return false; this.reason.value = reason; return confirm('¿Enviar esta publicación a la papelera?');">@csrf @method('DELETE')<input type="hidden" name="reason"><button class="min-h-10 rounded-xl border border-stone-300 px-3 text-sm font-semibold">Eliminar lógicamente</button></form></div></div>@endforeach</div>@endif
    </section>
@endif
@endsection
