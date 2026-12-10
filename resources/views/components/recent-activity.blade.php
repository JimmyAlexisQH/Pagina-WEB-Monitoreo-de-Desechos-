@props(['activities'])
<section class="dashboard-panel" aria-labelledby="recent-activity-title">
    <div class="flex items-center justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-800">Seguimiento</p><h2 id="recent-activity-title" class="mt-1 text-lg font-bold">Actividad reciente</h2></div><span class="dashboard-icon" aria-hidden="true">↗</span></div>
    @if($activities->isEmpty())
        <p class="mt-5 rounded-xl border border-stone-200 bg-stone-50 p-4 text-sm text-stone-600">Aún no hay intervenciones registradas en tus reportes asignados.</p>
    @else
        <ol class="mt-4 divide-y divide-stone-200">
            @foreach($activities as $activity)
                <li class="flex items-start justify-between gap-3 py-3"><div><p class="text-sm font-semibold">{{ ['report.status_updated' => 'Estado de atención actualizado', 'report.assigned' => 'Reporte asignado'][$activity->action] ?? 'Actividad de reporte' }}</p><p class="mt-1 text-xs text-stone-500">Reporte EA-{{ str_pad((string) $activity->subject_id, 6, '0', STR_PAD_LEFT) }}</p></div><time class="shrink-0 text-xs text-stone-500" datetime="{{ $activity->created_at?->toIso8601String() }}">{{ $activity->created_at?->format('d/m H:i') }}</time></li>
            @endforeach
        </ol>
    @endif
</section>
