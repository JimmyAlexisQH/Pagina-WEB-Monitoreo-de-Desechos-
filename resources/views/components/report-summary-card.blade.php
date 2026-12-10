@props(['report', 'audience'])
@php($statusTone = ['received' => 'border-stone-300 text-stone-900', 'assigned' => 'border-stone-300 text-stone-900', 'in_progress' => 'border-emerald-200 text-emerald-900', 'resolved' => 'border-emerald-200 text-emerald-900', 'not_procedent' => 'border-stone-300 text-stone-700'][$report->status] ?? 'border-stone-300 text-stone-700')
<article class="dashboard-panel report-summary-card">
    <div class="report-summary-card__photo">@include('reports._photo-gallery', ['photos' => $report->photos, 'report' => $report])</div>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-start justify-between gap-2"><div><p class="text-xs font-bold uppercase tracking-wide text-stone-500">Reporte EA-{{ str_pad((string) $report->id, 6, '0', STR_PAD_LEFT) }} · {{ $report->category->name }}</p><h3 class="mt-1 font-bold leading-snug">{{ $report->title }}</h3></div><span class="rounded-full border px-2.5 py-1 text-xs font-bold {{ $statusTone }}">{{ \App\Http\Controllers\ReportController::statusLabel($report->status) }}</span></div>
        <p class="mt-2 text-xs text-stone-500"><time datetime="{{ $report->created_at?->toIso8601String() }}">{{ $report->created_at?->format('d/m/Y') }}</time>@if($audience === 'staff')<span aria-hidden="true"> · </span>{{ $report->location_label ?: 'Ubicación aproximada no indicada' }}@endif</p>
        <a href="{{ route('reports.show', $report) }}" class="mt-3 inline-flex min-h-10 items-center font-semibold text-emerald-800 hover:underline">Ver seguimiento <span class="ml-2" aria-hidden="true">→</span></a>
    </div>
</article>
